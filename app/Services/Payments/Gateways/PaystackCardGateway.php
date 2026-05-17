<?php

namespace App\Services\Payments\Gateways;

use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaystackCardGateway extends AbstractRealCardGateway
{
    private const BASE_URL = 'https://api.paystack.co';

    private function paystackHttp(int $timeoutSeconds = 30): PendingRequest
    {
        $request = Http::timeout($timeoutSeconds);
        $opts = $this->paystackTlsClientOptions();
        if ($opts !== []) {
            $request = $request->withOptions($opts);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    private function paystackTlsClientOptions(): array
    {
        $caPath = trim((string) config('billing.gateways.paystack.cacert_path', ''));
        if ($caPath !== '' && is_readable($caPath)) {
            return ['verify' => $caPath];
        }

        $storageCa = storage_path('certs/cacert.pem');
        if (is_readable($storageCa)) {
            return ['verify' => $storageCa];
        }

        $iniCa = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');
        if (is_string($iniCa) && $iniCa !== '' && is_readable($iniCa)) {
            return ['verify' => $iniCa];
        }

        if (! (bool) config('billing.gateways.paystack.verify_ssl', true)) {
            return ['verify' => false];
        }

        return [];
    }

    public function initializeCardVerification(BillingSubscription $subscription, array $payload): array
    {
        $this->requireCredentials('paystack', ['public_key', 'secret_key']);
        $subscription->loadMissing('plan');

        $currency = strtoupper((string) ($subscription->plan?->currency ?? config('billing.currency', 'KES')));
        $major = $this->resolveVerificationAmountMajor($subscription);
        $amountSubunits = max(
            $this->toPaystackSubunits($major, $currency),
            (int) config('billing.gateways.paystack.minimum_verification_subunits', 100)
        );

        $reference = $this->newTransactionReference('SUB', $subscription->id);
        $secret = (string) config('billing.gateways.paystack.secret_key');
        $callbackUrl = route('billing.payment.callback', ['subscription_id' => $subscription->id], absolute: true);

        $response = $this->paystackHttp(30)
            ->withHeaders([
                'Authorization' => 'Bearer '.$secret,
                'Content-Type' => 'application/json',
            ])
            ->post(self::BASE_URL.'/transaction/initialize', [
                'email' => $subscription->customer_email,
                'amount' => $amountSubunits,
                'currency' => $currency,
                'reference' => $reference,
                'callback_url' => $callbackUrl,
                'metadata' => [
                    'billing_subscription_id' => $subscription->id,
                    'purpose' => 'card_verification',
                ],
                'channels' => ['card'],
            ]);

        $json = $response->json() ?? [];
        if (! $response->successful() || ! ($json['status'] ?? false)) {
            return $this->buildGatewayResponse([
                'successful' => false,
                'failure_reason' => (string) ($json['message'] ?? 'initialize_failed'),
                'response_code' => (string) data_get($json, 'data.code', 'initialize_error'),
                'raw_response' => $json,
            ]);
        }

        $data = (array) ($json['data'] ?? []);
        $authUrl = (string) ($data['authorization_url'] ?? '');
        if ($authUrl === '') {
            return $this->buildGatewayResponse([
                'successful' => false,
                'failure_reason' => 'missing_authorization_url',
                'raw_response' => $json,
            ]);
        }

        return array_merge($this->buildGatewayResponse([
            'successful' => false,
            'provider_reference' => $reference,
            'response_code' => 'initialize_ok',
            'raw_response' => $json,
        ]), [
            'redirect_url' => $authUrl,
            'pending_redirect' => true,
        ]);
    }

    public function handleVerificationCallback(array $payload): array
    {
        $this->requireCredentials('paystack', ['public_key', 'secret_key']);

        if (! empty($payload['paystack_charge'])) {
            return $this->mapPaystackChargeToResult((array) $payload['paystack_charge']);
        }

        $reference = (string) ($payload['reference'] ?? $payload['provider_reference'] ?? '');
        if ($reference === '') {
            return $this->buildGatewayResponse([
                'successful' => false,
                'failure_reason' => 'missing_reference',
                'raw_response' => $payload,
            ]);
        }

        return $this->verifyTransactionByReference($reference);
    }

    public function chargeTokenizedCard(BillingSubscription $subscription, float $amount, string $reason, ?BillingInvoice $invoice = null): array
    {
        $this->requireCredentials('paystack', ['public_key', 'secret_key']);

        $authCode = (string) ($subscription->provider_card_token ?? '');
        if ($authCode === '') {
            return $this->buildGatewayResponse([
                'successful' => false,
                'failure_reason' => 'invalid_card',
                'response_code' => 'missing_authorization',
                'raw_response' => [],
            ]);
        }

        $currency = strtoupper((string) ($invoice?->currency ?? config('billing.currency', 'KES')));
        $email = (string) $subscription->customer_email;
        $reference = $this->newTransactionReference('CHG', $subscription->id);
        $subunits = $this->toPaystackSubunits($amount, $currency);
        if ($subunits < 1) {
            return $this->buildGatewayResponse([
                'successful' => false,
                'failure_reason' => 'gateway_error',
                'response_code' => 'invalid_amount',
                'raw_response' => [],
            ]);
        }

        $metadata = [
            'billing_subscription_id' => $subscription->id,
            'reason' => $reason,
            'purpose' => 'recurring_charge',
        ];
        if ($invoice !== null) {
            $metadata['billing_invoice_id'] = $invoice->id;
        }

        $secret = (string) config('billing.gateways.paystack.secret_key');
        $response = $this->paystackHttp(45)
            ->withHeaders([
                'Authorization' => 'Bearer '.$secret,
                'Content-Type' => 'application/json',
            ])
            ->post(self::BASE_URL.'/transaction/charge_authorization', [
                'authorization_code' => $authCode,
                'email' => $email,
                'amount' => $subunits,
                'currency' => $currency,
                'reference' => $reference,
                'metadata' => $metadata,
            ]);

        $json = $response->json() ?? [];
        $data = (array) ($json['data'] ?? []);
        $ok = $response->successful()
            && ($json['status'] ?? false)
            && (($data['status'] ?? '') === 'success');

        if ($ok) {
            return $this->buildGatewayResponse([
                'successful' => true,
                'provider_reference' => (string) ($data['reference'] ?? $reference),
                'provider_customer_token' => (string) ($subscription->provider_customer_token ?? ''),
                'provider_card_token' => $authCode,
                'card_brand' => (string) ($subscription->card_brand ?? ''),
                'card_last_four' => (string) ($subscription->card_last_four ?? ''),
                'card_exp_month' => (string) ($subscription->card_exp_month ?? ''),
                'card_exp_year' => (string) ($subscription->card_exp_year ?? ''),
                'response_code' => 'success',
                'raw_response' => $json,
            ]);
        }

        $msg = (string) ($json['message'] ?? $data['gateway_response'] ?? 'charge_failed');
        $gatewayResp = (string) ($data['gateway_response'] ?? '');

        return $this->buildGatewayResponse([
            'successful' => false,
            'provider_reference' => (string) ($data['reference'] ?? $reference),
            'response_code' => (string) ($data['status'] ?? 'failed'),
            'failure_reason' => $this->normalizeFailureReason($msg, $gatewayResp),
            'raw_response' => $json,
        ]);
    }

    private function resolveVerificationAmountMajor(BillingSubscription $subscription): float
    {
        $method = (string) config('billing.verification_method', 'zero_auth');
        if ($method === 'first_charge' && $subscription->plan !== null) {
            return (float) $subscription->plan->price;
        }

        return (float) config('billing.verification_amount', 100);
    }

    /**
     * Paystack expects the smallest currency unit (e.g. kobo for NGN, pesewas for GHS, cents for KES/USD).
     */
    private function toPaystackSubunits(float $amountMajor, string $currency): int
    {
        $currency = strtoupper($currency);
        if (in_array($currency, ['NGN', 'GHS'], true)) {
            return (int) round($amountMajor * 100);
        }

        return (int) round($amountMajor * 100);
    }

    private function newTransactionReference(string $prefix, int $subscriptionId): string
    {
        return $prefix.'-'.$subscriptionId.'-'.strtoupper(Str::random(10));
    }

    private function verifyTransactionByReference(string $reference): array
    {
        $secret = (string) config('billing.gateways.paystack.secret_key');
        $response = $this->paystackHttp(30)
            ->withHeaders(['Authorization' => 'Bearer '.$secret])
            ->get(self::BASE_URL.'/transaction/verify/'.rawurlencode($reference));

        $json = $response->json() ?? [];
        if (! $response->successful() || ! ($json['status'] ?? false)) {
            return $this->buildGatewayResponse([
                'successful' => false,
                'failure_reason' => (string) ($json['message'] ?? 'verify_failed'),
                'provider_reference' => $reference,
                'raw_response' => $json,
            ]);
        }

        $data = (array) ($json['data'] ?? []);

        return $this->mapPaystackChargeToResult($data);
    }

    /**
     * @param  array<string, mixed>  $data  Paystack transaction object (verify or webhook payload.data)
     */
    private function mapPaystackChargeToResult(array $data): array
    {
        $reference = (string) ($data['reference'] ?? '');
        $gatewayResponse = strtolower((string) ($data['gateway_response'] ?? ''));
        $paid = ($data['status'] ?? '') === 'success'
            && (($data['paid'] ?? false) === true || filled($data['paid_at'] ?? null));

        if (! $paid) {
            return $this->buildGatewayResponse([
                'successful' => false,
                'provider_reference' => $reference,
                'failure_reason' => $this->normalizeFailureReason((string) ($data['message'] ?? $gatewayResponse), (string) ($data['gateway_response'] ?? '')),
                'response_code' => (string) ($data['status'] ?? 'failed'),
                'raw_response' => $data,
            ]);
        }

        $authorization = (array) ($data['authorization'] ?? []);
        $authCode = (string) ($authorization['authorization_code'] ?? '');
        $customer = (array) ($data['customer'] ?? []);
        $customerCode = (string) ($customer['customer_code'] ?? '');
        if ($customerCode === '' && isset($customer['id'])) {
            $customerCode = (string) $customer['id'];
        }

        if ($authCode === '' || $customerCode === '') {
            return $this->buildGatewayResponse([
                'successful' => false,
                'provider_reference' => $reference,
                'failure_reason' => 'missing_token_fields',
                'raw_response' => $data,
            ]);
        }

        return $this->buildGatewayResponse([
            'successful' => true,
            'provider_reference' => $reference,
            'provider_customer_token' => $customerCode,
            'provider_card_token' => $authCode,
            'card_brand' => (string) ($authorization['brand'] ?? $authorization['card_type'] ?? ''),
            'card_last_four' => (string) ($authorization['last4'] ?? ''),
            'card_exp_month' => (string) ($authorization['exp_month'] ?? ''),
            'card_exp_year' => (string) ($authorization['exp_year'] ?? ''),
            'response_code' => 'success',
            'raw_response' => $data,
        ]);
    }
}
