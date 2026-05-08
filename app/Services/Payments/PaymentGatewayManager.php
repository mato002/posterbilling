<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\CardPaymentGatewayInterface;
use App\Services\Payments\Gateways\DemoCardGateway;
use App\Services\Payments\Gateways\DpoCardGateway;
use App\Services\Payments\Gateways\FlutterwaveCardGateway;
use App\Services\Payments\Gateways\PaystackCardGateway;
use App\Services\Payments\Gateways\PesapalCardGateway;
use App\Services\Payments\Gateways\StripeCardGateway;
use InvalidArgumentException;
use RuntimeException;

class PaymentGatewayManager
{
    public function resolve(): CardPaymentGatewayInterface
    {
        $mode = (string) config('billing.gateway_mode', 'demo');
        $active = (string) config('billing.active_gateway', 'demo');

        if ($mode === 'real' && $active === 'demo') {
            throw new RuntimeException('Invalid gateway configuration: real mode cannot use demo gateway.');
        }

        if ($mode === 'demo' && $active !== 'demo') {
            throw new RuntimeException('Invalid gateway configuration: demo mode cannot use real gateways.');
        }

        $this->validateModeSelection($mode, $active);

        return match ($active) {
            'demo' => new DemoCardGateway(),
            'flutterwave' => new FlutterwaveCardGateway(),
            'paystack' => new PaystackCardGateway(),
            'pesapal' => new PesapalCardGateway(),
            'dpo' => new DpoCardGateway(),
            'stripe' => new StripeCardGateway(),
            default => throw new InvalidArgumentException("Unsupported billing gateway [{$active}]"),
        };
    }

    private function validateModeSelection(string $mode, string $active): void
    {
        if ($mode !== 'real') {
            return;
        }

        $requiredByGateway = [
            'flutterwave' => ['public_key', 'secret_key'],
            'paystack' => ['public_key', 'secret_key'],
            'pesapal' => ['consumer_key', 'consumer_secret'],
            'dpo' => ['company_token', 'service_type'],
            'stripe' => ['public_key', 'secret_key'],
        ];

        foreach ($requiredByGateway[$active] ?? [] as $key) {
            if (blank(config("billing.gateways.{$active}.{$key}"))) {
                throw new RuntimeException("Real gateway mode requires configured credentials for [{$active}]. Missing: {$key}");
            }
        }
    }
}
