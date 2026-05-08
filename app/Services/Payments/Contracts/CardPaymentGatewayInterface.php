<?php

namespace App\Services\Payments\Contracts;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;

interface CardPaymentGatewayInterface
{
    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array;

    public function handleVerificationCallback(array $payload): array;

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array;
}
