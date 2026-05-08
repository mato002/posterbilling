<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use RuntimeException;

class DpoCardGateway extends AbstractRealCardGateway
{
    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $this->requireCredentials('dpo', ['company_token', 'service_type']);
        throw new RuntimeException('DPO gateway is scaffolded but not implemented yet.');
    }

    public function handleVerificationCallback(array $payload): array
    {
        $this->requireCredentials('dpo', ['company_token', 'service_type']);
        throw new RuntimeException('DPO callback handling is scaffolded but not implemented yet.');
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $this->requireCredentials('dpo', ['company_token', 'service_type']);
        throw new RuntimeException('DPO tokenized charge is scaffolded but not implemented yet.');
    }
}
