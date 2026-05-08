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
            BillingPaymentAttempt::create([
                'billing_subscription_id' => $subscription->id,
                'attempt_type' => 'initial_verification',
                'attempted_amount' => 0,
                'successful_amount' => 0,
                'currency' => config('billing.currency', 'KES'),
                'status' => $verification['successful'] ? 'successful' : 'failed',
                'provider_name' => $gatewayName,
                'provider_reference' => $verification['provider_reference'] ?? null,
                'provider_response_code' => $verification['response_code'] ?? null,
                'failure_reason' => $verification['failure_reason'] ?: null,
                'attempted_at' => now(),
                'raw_response' => $this->sanitizeResponse($verification['raw_response'] ?? []),
            ]);

            return compact('subscription', 'verification');
        });
    }

    public function handleVerificationCallback(array $payload): BillingSubscription
    {
        return DB::transaction(function () use ($payload) {
            $subscription = BillingSubscription::lockForUpdate()->findOrFail($payload['subscription_id']);
            $providerReference = (string) ($payload['provider_reference'] ?? '');
            if ($providerReference !== '' && BillingPaymentAttempt::where('provider_reference', $providerReference)->exists()) {
                return $subscription;
            }
            $result = $this->gateway->handleVerificationCallback($payload);
            $mode = (string) config('billing.gateway_mode', 'demo');
            if ($mode === 'real' && $result['successful'] && (blank($result['provider_customer_token'] ?? null) || blank($result['provider_card_token'] ?? null))) {
                $result['successful'] = false;
                $result['failure_reason'] = 'missing_token_fields';
            }

            BillingPaymentAttempt::create([
                'billing_subscription_id' => $subscription->id,
                'attempt_type' => 'initial_verification',
                'attempted_amount' => 0,
                'successful_amount' => 0,
                'currency' => config('billing.currency', 'KES'),
                'status' => $result['successful'] ? 'successful' : 'failed',
                'provider_name' => config('billing.active_gateway', 'demo'),
                'provider_reference' => $result['provider_reference'] ?? $providerReference,
                'provider_response_code' => $result['response_code'] ?? null,
                'failure_reason' => $result['failure_reason'] ?: null,
                'attempted_at' => now(),
                'raw_response' => $this->sanitizeResponse($result['raw_response'] ?? []),
            ]);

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
                $subscription->next_billing_at = $this->calculateNextBillingDate($subscription, now());
                $subscription->metadata = array_merge((array) $subscription->metadata, [
                    'last_provider_reference' => $result['provider_reference'] ?? $providerReference,
                ]);
                Notification::route('mail', $subscription->customer_email)->notify(new CardVerificationSuccessfulNotification($subscription));
                $subscription->save();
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
