<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use RuntimeException;

class FlutterwaveCardGateway extends AbstractRealCardGateway
{
    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $this->requireCredentials('flutterwave', ['public_key', 'secret_key']);
        throw new RuntimeException('Flutterwave gateway is scaffolded but not implemented yet.');
    }

    public function handleVerificationCallback(array $payload): array
    {
        $this->requireCredentials('flutterwave', ['public_key', 'secret_key']);
        throw new RuntimeException('Flutterwave callback handling is scaffolded but not implemented yet.');
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $this->requireCredentials('flutterwave', ['public_key', 'secret_key']);
        throw new RuntimeException('Flutterwave tokenized charge is scaffolded but not implemented yet.');
    }
}
