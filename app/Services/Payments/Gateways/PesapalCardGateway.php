<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use RuntimeException;

class PesapalCardGateway extends AbstractRealCardGateway
{
    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $this->requireCredentials('pesapal', ['consumer_key', 'consumer_secret']);
        throw new RuntimeException('Pesapal gateway is scaffolded but not implemented yet.');
    }

    public function handleVerificationCallback(array $payload): array
    {
        $this->requireCredentials('pesapal', ['consumer_key', 'consumer_secret']);
        throw new RuntimeException('Pesapal callback handling is scaffolded but not implemented yet.');
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $this->requireCredentials('pesapal', ['consumer_key', 'consumer_secret']);
        throw new RuntimeException('Pesapal tokenized charge is scaffolded but not implemented yet.');
    }
}
