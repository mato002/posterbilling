<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use RuntimeException;

class PaystackCardGateway extends AbstractRealCardGateway
{
    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $this->requireCredentials('paystack', ['public_key', 'secret_key']);
        throw new RuntimeException('Paystack gateway is scaffolded but not implemented yet.');
    }

    public function handleVerificationCallback(array $payload): array
    {
        $this->requireCredentials('paystack', ['public_key', 'secret_key']);
        throw new RuntimeException('Paystack callback handling is scaffolded but not implemented yet.');
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $this->requireCredentials('paystack', ['public_key', 'secret_key']);
        throw new RuntimeException('Paystack tokenized charge is scaffolded but not implemented yet.');
    }
}
