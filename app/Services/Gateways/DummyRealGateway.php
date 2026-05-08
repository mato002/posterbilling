<?php

namespace App\Services\Gateways;

use App\Services\Payments\Contracts\CardPaymentGatewayInterface;
use App\Models\BillingPaymentMethod;
use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use Illuminate\Support\Str;

class DummyRealGateway implements CardPaymentGatewayInterface
{
    public function initializeCardVerification($customer, BillingSubscription $subscription, float $amount)
    {
        return [
            'status' => 'success',
            'checkout_url' => route('billing_test.dummy_checkout', $subscription),
            'reference' => 'ref_' . Str::random(10)
        ];
    }

    public function handleVerificationCallback(array $payload)
    {
        $cardNumber = $payload['card_number'] ?? '';
        $lastFour = substr($cardNumber, -4);
        
        $status = 'success';
        if ($lastFour === '0002') $status = 'failed';
        if ($lastFour === '0069') $status = 'failed';

        return [
            'status' => $status,
            'provider_customer_token' => 'cus_' . Str::random(14),
            'provider_card_token' => 'tok_' . Str::random(14),
            'authorization_code' => 'auth_' . Str::random(8),
            'card_brand' => $this->guessBrand($cardNumber),
            'card_last_four' => $lastFour,
            'card_exp_month' => $payload['exp_month'] ?? '12',
            'card_exp_year' => $payload['exp_year'] ?? '2030',
            'reference' => 'veri_' . Str::random(10),
            'raw_response' => ['simulated_response' => 'Mock verification payload']
        ];
    }

    public function voidAuthorization(string $provider_reference)
    {
        return [
            'status' => 'success',
            'message' => 'Authorization voided successfully'
        ];
    }

    public function chargeTokenizedCard(BillingPaymentMethod $paymentMethod, float $amount, BillingInvoice $invoice)
    {
        // Simulate real response based on card last four
        $lastFour = $paymentMethod->card_last_four;
        
        $status = 'successful';
        $failureReason = null;
        $successfulAmount = $amount;
        
        if ($lastFour === '0002') {
            $status = 'failed';
            $failureReason = 'invalid_card';
            $successfulAmount = 0;
        } elseif ($lastFour === '0069') {
            $status = 'failed';
            $failureReason = 'expired_card';
            $successfulAmount = 0;
        } elseif ($lastFour === '9995') {
            // Insufficient funds scenario.
            // Let's make it succeed if the requested amount is exactly 50% of the invoice's original balance (for testing),
            // or we just fail anything above 1000 KES.
            $maxFund = 1000;
            if ($amount > $maxFund) {
                $status = 'failed';
                $failureReason = 'insufficient_funds';
                $successfulAmount = 0;
            } else {
                $status = 'successful';
                $failureReason = null;
                $successfulAmount = $amount;
            }
        }

        return [
            'status' => $status,
            'successful_amount' => $successfulAmount,
            'failure_reason' => $this->normalizeFailureReason($failureReason),
            'provider_reference' => 'ch_' . Str::random(14),
            'raw_response' => [
                'charge_id' => 'ch_' . Str::random(14),
                'amount_attempted' => $amount,
                'gateway_status' => $status,
                'raw_code' => $failureReason
            ]
        ];
    }

    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        return true;
    }

    public function normalizeFailureReason($gatewayResponse): string
    {
        // In a real gateway, this would map provider-specific error codes (e.g. 'card_declined', 'insufficient_funds')
        // to our standard enums. Since DummyRealGateway already returns our standard enums, just return it.
        return $gatewayResponse ?? '';
    }

    private function guessBrand($cardNumber)
    {
        if (str_starts_with($cardNumber, '4')) return 'Visa';
        if (str_starts_with($cardNumber, '5')) return 'MasterCard';
        if (str_starts_with($cardNumber, '3')) return 'Amex';
        return 'Card';
    }
}
