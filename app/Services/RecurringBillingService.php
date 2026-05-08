<?php

namespace App\Services;

use App\Models\BillingInvoice;
use App\Models\BillingPaymentAttempt;
use App\Models\BillingSubscription;
use App\Notifications\PartialPaymentReceivedNotification;
use App\Notifications\PaymentFailedNotification;
use App\Notifications\PaymentSuccessfulNotification;
use App\Notifications\SubscriptionSuspendedNotification;
use App\Services\Payments\Contracts\CardPaymentGatewayInterface;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class RecurringBillingService
{
    public function __construct(private readonly CardPaymentGatewayInterface $gateway)
    {
    }

    public function billDueSubscriptions(): array
    {
        $summary = ['checked' => 0, 'invoices_created' => 0, 'full_payments_successful' => 0, 'partial_payments_successful' => 0, 'failed_payments' => 0, 'suspended_subscriptions' => 0];
        $subs = BillingSubscription::with('plan')->whereIn('status', ['active', 'past_due'])->whereNotNull('next_billing_at')->where('next_billing_at', '<=', now())->get();
        foreach ($subs as $sub) {
            $summary['checked']++;
            $r = $this->billSubscription($sub);
            $summary['invoices_created'] += $r['invoice_created'] ? 1 : 0;
            $summary['full_payments_successful'] += $r['full_payment_successful'] ? 1 : 0;
            $summary['partial_payments_successful'] += $r['partial_payment_successful'] ? 1 : 0;
            $summary['failed_payments'] += $r['failed_payment'] ? 1 : 0;
            $summary['suspended_subscriptions'] += $r['suspended'] ? 1 : 0;
        }
        return $summary;
    }

    public function billSubscription(BillingSubscription $subscription, bool $force = false): array
    {
        return DB::transaction(function () use ($subscription, $force) {
            $subscription = BillingSubscription::with('plan')->lockForUpdate()->findOrFail($subscription->id);
            if (! $force && ! $this->canAttemptToday($subscription)) {
                return ['invoice_created' => false, 'full_payment_successful' => false, 'partial_payment_successful' => false, 'failed_payment' => false, 'suspended' => false];
            }
            $invoice = $this->getOrCreateInvoice($subscription);
            $result = $this->attemptCollection($subscription, $invoice, false);
            $this->evaluateSuspension($subscription, $invoice);
            return ['invoice_created' => $invoice->wasRecentlyCreated, 'full_payment_successful' => $result['full_success'], 'partial_payment_successful' => $result['partial_success'], 'failed_payment' => $result['failed'], 'suspended' => $subscription->fresh()->status === 'suspended'];
        });
    }

    public function retryPartialBalances(): array
    {
        $summary = ['checked' => 0, 'partial_payments_successful' => 0, 'failed_payments' => 0];
        $invoices = BillingInvoice::whereIn('status', ['unpaid', 'partially_paid'])->get();
        foreach ($invoices as $invoice) {
            $summary['checked']++;
            DB::transaction(function () use ($invoice, &$summary) {
                $invoice = BillingInvoice::lockForUpdate()->findOrFail($invoice->id);
                $subscription = BillingSubscription::with('plan')->lockForUpdate()->findOrFail($invoice->billing_subscription_id);
                if (! $this->canAttemptToday($subscription)) {
                    return;
                }
                $r = $this->attemptCollection($subscription, $invoice, true);
                $summary['partial_payments_successful'] += $r['partial_success'] ? 1 : 0;
                $summary['failed_payments'] += $r['failed'] ? 1 : 0;
            });
        }
        return $summary;
    }

    private function attemptCollection(BillingSubscription $subscription, BillingInvoice $invoice, bool $retry): array
    {
        if ((float) $invoice->balance <= 0) {
            return ['full_success' => false, 'partial_success' => false, 'failed' => false];
        }
        $balance = (float) $invoice->balance;
        $full = $this->chargeAttempt($subscription, $invoice, $balance, $retry ? 'retry' : 'full_charge');
        if ($full['successful']) {
            $this->applySuccessful($subscription, $invoice, $balance, false);
            return ['full_success' => true, 'partial_success' => false, 'failed' => false];
        }
        if (($full['failure_reason'] ?? '') !== 'insufficient_funds') {
            if (in_array($full['failure_reason'] ?? '', ['expired_card', 'invalid_card'], true)) {
                $subscription->update(['status' => 'past_due']);
            }
            Notification::route('mail', $subscription->customer_email)->notify(new PaymentFailedNotification($subscription, $invoice, $full['failure_reason'] ?? 'charge_failed'));
            return ['full_success' => false, 'partial_success' => false, 'failed' => true];
        }
        foreach ($this->fallbackAmounts((float) $invoice->balance) as $amount) {
            $partial = $this->chargeAttempt($subscription, $invoice, $amount, 'partial_charge');
            if ($partial['successful']) {
                $this->applySuccessful($subscription, $invoice, $amount, true);
                return ['full_success' => false, 'partial_success' => true, 'failed' => false];
            }
        }
        $invoice->update(['status' => $invoice->amount_paid > 0 ? 'partially_paid' : 'failed']);
        $subscription->update(['status' => 'past_due']);
        Notification::route('mail', $subscription->customer_email)->notify(new PaymentFailedNotification($subscription, $invoice, 'insufficient_funds'));
        return ['full_success' => false, 'partial_success' => false, 'failed' => true];
    }

    private function chargeAttempt(BillingSubscription $subscription, BillingInvoice $invoice, float $amount, string $attemptType): array
    {
        $r = $this->gateway->chargeTokenizedCard($subscription, $amount, "Invoice {$invoice->invoice_number}", $invoice);
        BillingPaymentAttempt::create([
            'billing_subscription_id' => $subscription->id,
            'billing_invoice_id' => $invoice->id,
            'attempt_type' => $attemptType,
            'attempted_amount' => $amount,
            'successful_amount' => $r['successful'] ? $amount : 0,
            'currency' => $invoice->currency,
            'status' => $r['successful'] ? 'successful' : 'failed',
            'provider_name' => config('billing.active_gateway', 'demo'),
            'provider_reference' => $r['provider_reference'] ?? null,
            'provider_response_code' => $r['response_code'] ?? null,
            'failure_reason' => $r['failure_reason'] ?: null,
            'attempted_at' => now(),
            'raw_response' => $this->sanitizeResponse($r['raw_response'] ?? []),
        ]);
        return $r;
    }

    private function applySuccessful(BillingSubscription $subscription, BillingInvoice $invoice, float $amount, bool $partial): void
    {
        $invoice->amount_paid = round((float) $invoice->amount_paid + $amount, 2);
        $invoice->balance = round((float) $invoice->amount_due - (float) $invoice->amount_paid, 2);
        if ($invoice->balance <= 0) {
            $invoice->status = 'paid';
            $invoice->paid_at = now();
            $subscription->status = 'active';
            $subscription->last_billed_at = now();
            $subscription->next_billing_at = match ($subscription->plan->billing_cycle) {
                'daily' => now()->addDay(),
                'weekly' => now()->addWeek(),
                default => now()->addMonth(),
            };
            Notification::route('mail', $subscription->customer_email)->notify(new PaymentSuccessfulNotification($subscription, $invoice, ''));
        } else {
            $invoice->status = 'partially_paid';
            $subscription->status = 'past_due';
            Notification::route('mail', $subscription->customer_email)->notify(new PartialPaymentReceivedNotification($subscription, $invoice, $amount));
        }
        $invoice->save();
        $subscription->save();
    }

    private function getOrCreateInvoice(BillingSubscription $subscription): BillingInvoice
    {
        $start = now()->startOfDay();
        $end = match ($subscription->plan->billing_cycle) {
            'daily' => $start->copy()->endOfDay(),
            'weekly' => $start->copy()->addWeek()->subDay(),
            default => $start->copy()->addMonth()->subDay(),
        };
        return BillingInvoice::firstOrCreate(
            ['billing_subscription_id' => $subscription->id, 'billing_period_start' => $start->toDateString(), 'billing_period_end' => $end->toDateString()],
            ['invoice_number' => 'INV-'.strtoupper(Str::random(10)), 'amount_due' => $subscription->plan->price, 'amount_paid' => 0, 'balance' => $subscription->plan->price, 'currency' => config('billing.currency', 'KES'), 'status' => 'unpaid', 'due_at' => now()]
        );
    }

    private function fallbackAmounts(float $balance): array
    {
        $minimum = (float) config('billing.minimum_partial_amount', 50);
        $amounts = [];
        foreach ((array) config('billing.fallback_percentages', [100, 75, 50, 25]) as $p) {
            $c = round(($p / 100) * $balance, 2);
            if ($c >= $minimum && $c <= $balance) {
                $amounts[] = $c;
            }
        }
        foreach ((array) config('billing.fallback_fixed_amounts', [500, 200, 100, 50]) as $f) {
            $c = (float) $f;
            if ($c >= $minimum && $c <= $balance) {
                $amounts[] = $c;
            }
        }
        $amounts = array_values(array_unique($amounts));
        rsort($amounts);
        return $amounts;
    }

    private function canAttemptToday(BillingSubscription $subscription): bool
    {
        return BillingPaymentAttempt::where('billing_subscription_id', $subscription->id)
            ->whereDate('attempted_at', now()->toDateString())
            ->count() < (int) config('billing.max_daily_attempts_per_subscription', 5);
    }

    private function evaluateSuspension(BillingSubscription $subscription, BillingInvoice $invoice): void
    {
        if ($invoice->status === 'paid') {
            return;
        }
        if ($invoice->due_at->diffInDays(now()) >= (int) config('billing.suspend_after_days_past_due', 7)) {
            $subscription->update(['status' => 'suspended']);
            Notification::route('mail', $subscription->customer_email)->notify(new SubscriptionSuspendedNotification($subscription, $invoice));
        }
    }

    private function sanitizeResponse(array $response): array
    {
        return collect($response)->except(['card_number', 'pan', 'cvv', 'cvc', 'security_code'])->all();
    }
}
