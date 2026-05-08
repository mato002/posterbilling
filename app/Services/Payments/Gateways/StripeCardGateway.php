<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use RuntimeException;

class StripeCardGateway extends AbstractRealCardGateway
{
    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $this->requireCredentials('stripe', ['public_key', 'secret_key']);
        throw new RuntimeException('Stripe gateway is scaffolded but not implemented yet.');
    }

    public function handleVerificationCallback(array $payload): array
    {
        $this->requireCredentials('stripe', ['public_key', 'secret_key']);
        throw new RuntimeException('Stripe callback handling is scaffolded but not implemented yet.');
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $this->requireCredentials('stripe', ['public_key', 'secret_key']);
        throw new RuntimeException('Stripe tokenized charge is scaffolded but not implemented yet.');
    }
}
