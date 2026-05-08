<?php

namespace App\Services\Payments\Gateways;

use App\Services\Payments\Contracts\CardPaymentGatewayInterface;
use RuntimeException;

abstract class AbstractRealCardGateway implements CardPaymentGatewayInterface
{
    protected function sanitizePayload(array $payload): array
    {
        $forbidden = ['card_number', 'pan', 'cvv', 'cvc', 'security_code'];

        foreach ($forbidden as $key) {
            unset($payload[$key]);
        }

        return $payload;
    }

    protected function maskCardData(?string $value): string
    {
        if (! $value) {
            return '';
        }

        return str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }

    protected function normalizeFailureReason(?string $reason, ?string $responseCode = null): string
    {
        $value = strtolower((string) ($reason ?: $responseCode ?: 'gateway_error'));

        return match (true) {
            str_contains($value, 'insufficient') => 'insufficient_funds',
            str_contains($value, 'expired') => 'expired_card',
            str_contains($value, 'invalid') => 'invalid_card',
            str_contains($value, 'fraud') => 'suspected_fraud',
            str_contains($value, 'do_not_honor') => 'do_not_honor',
            str_contains($value, 'stolen') => 'stolen_card',
            default => 'gateway_error',
        };
    }

    protected function validateTokenFields(array $response): void
    {
        $required = ['provider_customer_token', 'provider_card_token'];

        foreach ($required as $field) {
            if (blank($response[$field] ?? null)) {
                throw new RuntimeException("Gateway did not return required token field: {$field}");
            }
        }
    }

    protected function buildGatewayResponse(array $data): array
    {
        return [
            'successful' => (bool) ($data['successful'] ?? false),
            'provider_reference' => $data['provider_reference'] ?? '',
            'provider_customer_token' => $data['provider_customer_token'] ?? '',
            'provider_card_token' => $data['provider_card_token'] ?? '',
            'card_brand' => $data['card_brand'] ?? '',
            'card_last_four' => $data['card_last_four'] ?? '',
            'card_exp_month' => $data['card_exp_month'] ?? '',
            'card_exp_year' => $data['card_exp_year'] ?? '',
            'response_code' => $data['response_code'] ?? '',
            'failure_reason' => $data['failure_reason'] ?? '',
            'raw_response' => $this->sanitizePayload($data['raw_response'] ?? []),
            'redirect_url' => $data['redirect_url'] ?? null,
            'status' => $data['status'] ?? '',
        ];
    }

    protected function requireCredentials(string $gatewayKey, array $requiredKeys): void
    {
        $config = (array) config("billing.gateways.{$gatewayKey}", []);

        foreach ($requiredKeys as $key) {
            if (blank($config[$key] ?? null)) {
                throw new RuntimeException("{$gatewayKey} gateway is not configured. Missing credential: {$key}");
            }
        }
    }
}
