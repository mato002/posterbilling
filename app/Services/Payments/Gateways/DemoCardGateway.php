<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use App\Services\Payments\Contracts\CardPaymentGatewayInterface;
use Illuminate\Support\Str;

class DemoCardGateway implements CardPaymentGatewayInterface
{
    // Simulation-only gateway for local UI and flow testing.

    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $mode = $payload['demo_mode'] ?? 'success';

        return [
            'successful' => $mode !== 'failed_verification',
            'provider_reference' => 'demo-verif-'.Str::uuid(),
            'provider_customer_token' => 'demo-customer-'.$subscription->id,
            'provider_card_token' => 'demo-card-'.$subscription->id,
            'card_brand' => 'VISA',
            'card_last_four' => '4242',
            'card_exp_month' => '12',
            'card_exp_year' => '2030',
            'response_code' => $mode === 'failed_verification' ? 'VERIFICATION_FAILED' : 'VERIFIED',
            'failure_reason' => $mode === 'failed_verification' ? 'verification_declined' : '',
            'raw_response' => ['mode' => $mode],
            'redirect_url' => route('billing.payment.callback', [
                'subscription_id' => $subscription->id,
                'status' => $mode === 'failed_verification' ? 'failed' : 'successful',
                'provider_reference' => 'demo-verif-cb-'.$subscription->id,
            ]),
        ];
    }

    public function handleVerificationCallback(array $payload): array
    {
        $status = $payload['status'] ?? 'failed';

        return [
            'successful' => $status === 'successful',
            'provider_reference' => $payload['provider_reference'] ?? 'demo-callback-'.Str::uuid(),
            'provider_customer_token' => $payload['provider_customer_token'] ?? ('demo-customer-'.($payload['subscription_id'] ?? 'unknown')),
            'provider_card_token' => $payload['provider_card_token'] ?? ('demo-card-'.($payload['subscription_id'] ?? 'unknown')),
            'card_brand' => $payload['card_brand'] ?? 'VISA',
            'card_last_four' => $payload['card_last_four'] ?? '4242',
            'card_exp_month' => $payload['card_exp_month'] ?? '12',
            'card_exp_year' => $payload['card_exp_year'] ?? '2030',
            'response_code' => $status === 'successful' ? 'VERIFIED' : 'VERIFICATION_FAILED',
            'failure_reason' => $status === 'successful' ? '' : ($payload['failure_reason'] ?? 'verification_failed'),
            'raw_response' => $payload,
        ];
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $mode = data_get($subscription->metadata, 'demo_charge_mode', 'success');
        $isFirstAttempt = ! $subscription->paymentAttempts()->whereIn('attempt_type', ['full_charge', 'partial_charge', 'retry'])->exists();

        if ($mode === 'insufficient_funds_then_success' && $isFirstAttempt) {
            $mode = 'insufficient_funds';
        } elseif ($mode === 'insufficient_funds_then_success') {
            $mode = 'success';
        }

        $successful = $mode === 'success';

        return [
            'successful' => $successful,
            'provider_reference' => 'demo-charge-'.Str::uuid(),
            'provider_customer_token' => $subscription->provider_customer_token ?? 'demo-customer-'.$subscription->id,
            'provider_card_token' => $subscription->provider_card_token ?? 'demo-card-'.$subscription->id,
            'card_brand' => $subscription->card_brand ?? 'VISA',
            'card_last_four' => $subscription->card_last_four ?? '4242',
            'card_exp_month' => $subscription->card_exp_month ?? '12',
            'card_exp_year' => $subscription->card_exp_year ?? '2030',
            'response_code' => $successful ? 'APPROVED' : strtoupper($mode),
            'failure_reason' => match ($mode) {
                'insufficient_funds' => 'insufficient_funds',
                'expired_card' => 'expired_card',
                'invalid_card' => 'invalid_card',
                default => '',
            },
            'raw_response' => [
                'reason' => $reason,
                'amount' => $amount,
                'invoice_id' => $invoice?->id,
                'mode' => $mode,
            ],
        ];
    }
}
