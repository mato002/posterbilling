<?php

namespace App\Services;

use App\Models\BillingPaymentAttempt;
use App\Models\BillingPaymentMandate;
use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use App\Notifications\CardVerificationFailedNotification;
use App\Notifications\CardVerificationSuccessfulNotification;
use App\Services\Payments\Contracts\CardPaymentGatewayInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

class RecurringSubscriptionService
{
    public function __construct(
        private readonly CardPaymentGatewayInterface $gateway,
        private readonly RecurringBillingService $billingService,
    ) {
    }

    public function createPendingSubscription(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $plan = BillingPlan::findOrFail($data['billing_plan_id']);
            $gatewayName = (string) config('billing.active_gateway', 'demo');
            $gatewayMode = (string) config('billing.gateway_mode', 'demo');
            $metadata = [];
            if ($gatewayMode === 'demo') {
                $metadata['demo_mode'] = $data['demo_mode'] ?? 'success';
                $metadata['demo_charge_mode'] = $data['demo_charge_mode'] ?? 'success';
            }
            $subscription = BillingSubscription::create([
                'customer_id' => $data['customer_id'] ?? null,
                'billing_plan_id' => $plan->id,
                'billable_type' => $data['billable_type'] ?? null,
                'billable_id' => $data['billable_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'],
                'service_address' => $data['service_address'],
                'status' => 'pending_verification',
                'provider_name' => $gatewayName,
                'metadata' => $metadata,
            ]);

            BillingPaymentMandate::create([
                'billing_subscription_id' => $subscription->id,
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'mandate_text' => $data['mandate_text'],
                'accepted_at' => now(),
                'ip_address' => $data['ip_address'] ?? null,
                'user_agent' => $data['user_agent'] ?? null,
            ]);

            $safePayload = collect($data)->except(['card_number', 'pan', 'cvv', 'cvc'])->all();
            $verification = $this->gateway->initializeCardVerification($subscription, $safePayload);
            $isAsyncRedirect = filled($verification['redirect_url'] ?? null) && ! ($verification['successful'] ?? false);
            $attemptStatus = $isAsyncRedirect ? 'pending' : (($verification['successful'] ?? false) ? 'successful' : 'failed');
            BillingPaymentAttempt::create([
                'billing_subscription_id' => $subscription->id,
                'attempt_type' => 'initial_verification',
                'attempted_amount' => 0,
                'successful_amount' => 0,
                'currency' => config('billing.currency', 'KES'),
                'status' => $attemptStatus,
                'provider_name' => $gatewayName,
                'provider_reference' => $verification['provider_reference'] ?? null,
                'provider_response_code' => $verification['response_code'] ?? null,
                'failure_reason' => $verification['failure_reason'] ?: null,
                'attempted_at' => now(),
                'raw_response' => $this->sanitizeResponse($verification['raw_response'] ?? []),
            ]);

            if ($gatewayMode === 'real' && ! filled($verification['redirect_url'] ?? null) && ! ($verification['successful'] ?? false)) {
                $msg = (string) ($verification['failure_reason'] ?: data_get($verification['raw_response'] ?? [], 'message', 'Secure payment could not be started.'));
                throw new RuntimeException($msg);
            }

            return compact('subscription', 'verification');
        });
    }

    public function handleVerificationCallback(array $payload): BillingSubscription
    {
        return DB::transaction(function () use ($payload) {
            $subscription = BillingSubscription::lockForUpdate()->findOrFail($payload['subscription_id']);

            if ($subscription->status === 'active' && $subscription->card_verified_at) {
                return $subscription;
            }

            $incomingRef = (string) ($payload['reference'] ?? $payload['provider_reference'] ?? '');
            if ($incomingRef === '' && ! empty($payload['paystack_charge'])) {
                $incomingRef = (string) (((array) $payload['paystack_charge'])['reference'] ?? '');
            }
            if ($incomingRef !== '' && BillingPaymentAttempt::where('billing_subscription_id', $subscription->id)
                ->where('provider_reference', $incomingRef)
                ->where('attempt_type', 'initial_verification')
                ->where('status', 'successful')
                ->exists()) {
                return $subscription;
            }

            $result = $this->gateway->handleVerificationCallback($payload);
            $mode = (string) config('billing.gateway_mode', 'demo');
            if ($mode === 'real' && $result['successful'] && (blank($result['provider_customer_token'] ?? null) || blank($result['provider_card_token'] ?? null))) {
                $result['successful'] = false;
                $result['failure_reason'] = 'missing_token_fields';
            }

            $reference = (string) ($result['provider_reference'] ?? $incomingRef);

            $pending = $reference !== ''
                ? BillingPaymentAttempt::where('billing_subscription_id', $subscription->id)
                    ->where('provider_reference', $reference)
                    ->where('attempt_type', 'initial_verification')
                    ->where('status', 'pending')
                    ->first()
                : null;

            if ($pending) {
                if ($result['successful']) {
                    $pending->update([
                        'status' => 'successful',
                        'provider_name' => config('billing.active_gateway', 'demo'),
                        'provider_response_code' => $result['response_code'] ?? null,
                        'failure_reason' => null,
                        'raw_response' => $this->sanitizeResponse($result['raw_response'] ?? []),
                    ]);
                } else {
                    $pending->update([
                        'status' => 'failed',
                        'provider_name' => config('billing.active_gateway', 'demo'),
                        'provider_response_code' => $result['response_code'] ?? null,
                        'failure_reason' => $result['failure_reason'] ?: null,
                        'raw_response' => $this->sanitizeResponse($result['raw_response'] ?? []),
                    ]);
                }
            } else {
                BillingPaymentAttempt::create([
                    'billing_subscription_id' => $subscription->id,
                    'attempt_type' => 'initial_verification',
                    'attempted_amount' => 0,
                    'successful_amount' => 0,
                    'currency' => config('billing.currency', 'KES'),
                    'status' => $result['successful'] ? 'successful' : 'failed',
                    'provider_name' => config('billing.active_gateway', 'demo'),
                    'provider_reference' => $reference !== '' ? $reference : null,
                    'provider_response_code' => $result['response_code'] ?? null,
                    'failure_reason' => $result['failure_reason'] ?: null,
                    'attempted_at' => now(),
                    'raw_response' => $this->sanitizeResponse($result['raw_response'] ?? []),
                ]);
            }

            $subscription->fill([
                'provider_name' => config('billing.active_gateway', 'demo'),
                'provider_customer_token' => $result['provider_customer_token'] ?? $subscription->provider_customer_token,
                'provider_card_token' => $result['provider_card_token'] ?? $subscription->provider_card_token,
                'card_brand' => $result['card_brand'] ?? $subscription->card_brand,
                'card_last_four' => $result['card_last_four'] ?? $subscription->card_last_four,
                'card_exp_month' => $result['card_exp_month'] ?? $subscription->card_exp_month,
                'card_exp_year' => $result['card_exp_year'] ?? $subscription->card_exp_year,
            ]);

            if ($result['successful']) {
                $subscription->status = 'active';
                $subscription->card_verified_at = now();
                $subscription->starts_at = $subscription->starts_at ?? now();
                $subscription->next_billing_at = $this->calculateNextBillingDate($subscription->loadMissing('plan'), now());
                $subscription->metadata = array_merge((array) $subscription->metadata, [
                    'last_provider_reference' => $reference,
                ]);
                $subscription->save();

                if ($subscription->mandate) {
                    $subscription->mandate->update([
                        'provider_authorization_code' => $result['provider_card_token'] ?? null,
                    ]);
                }

                Notification::route('mail', $subscription->customer_email)->notify(new CardVerificationSuccessfulNotification($subscription));
                $this->billingService->billSubscription($subscription->fresh(), true);
            } else {
                $subscription->status = 'pending_verification';
                $subscription->save();
                Notification::route('mail', $subscription->customer_email)->notify(new CardVerificationFailedNotification($subscription, $result['failure_reason'] ?? 'verification_failed'));
            }

            return $subscription->fresh();
        });
    }

    public function calculateNextBillingDate(BillingSubscription $subscription, Carbon $from): Carbon
    {
        return match ($subscription->plan->billing_cycle) {
            'daily' => $from->copy()->addDay(),
            'weekly' => $from->copy()->addWeek(),
            default => $from->copy()->addMonth(),
        };
    }

    private function sanitizeResponse(array $response): array
    {
        return collect($response)->except(['card_number', 'pan', 'cvv', 'cvc', 'security_code'])->all();
    }
}
