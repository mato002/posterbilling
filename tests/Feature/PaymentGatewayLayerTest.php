<?php

namespace Tests\Feature;

use App\Models\BillingPlan;
use App\Models\BillingSubscription;
use App\Services\Payments\Gateways\DemoCardGateway;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PaymentGatewayLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_manager_resolves_demo_gateway_in_demo_mode(): void
    {
        config()->set('billing.gateway_mode', 'demo');
        config()->set('billing.active_gateway', 'demo');

        $gateway = app(PaymentGatewayManager::class)->resolve();

        $this->assertInstanceOf(DemoCardGateway::class, $gateway);
    }

    public function test_gateway_manager_blocks_invalid_mode_pairs(): void
    {
        config()->set('billing.gateway_mode', 'real');
        config()->set('billing.active_gateway', 'demo');
        $this->expectException(RuntimeException::class);
        app(PaymentGatewayManager::class)->resolve();
    }

    public function test_gateway_manager_requires_credentials_in_real_mode(): void
    {
        config()->set('billing.gateway_mode', 'real');
        config()->set('billing.active_gateway', 'stripe');
        config()->set('billing.gateways.stripe.public_key', null);
        config()->set('billing.gateways.stripe.secret_key', null);

        $this->expectException(RuntimeException::class);
        app(PaymentGatewayManager::class)->resolve();
    }

    public function test_subscription_view_shows_demo_controls_only_in_demo_mode(): void
    {
        $plans = collect();

        $this->view('billing.subscriptions.create', [
            'plans' => $plans,
            'plansJson' => [],
            'gatewayMode' => 'demo',
            'activeGateway' => 'demo',
            'termsUrl' => null,
            'prefillBillableType' => null,
            'prefillBillableId' => null,
        ])->assertSee('Test mode')
            ->assertSee('Simulation options');

        $this->view('billing.subscriptions.create', [
            'plans' => $plans,
            'plansJson' => [],
            'gatewayMode' => 'real',
            'activeGateway' => 'stripe',
            'termsUrl' => 'https://example.com/terms',
            'prefillBillableType' => null,
            'prefillBillableId' => null,
        ])->assertDontSee('Test mode')
            ->assertDontSee('Simulation options')
            ->assertSee('Secure checkout');
    }

    public function test_webhook_rejects_unsigned_request_in_real_mode(): void
    {
        $subscription = $this->createSubscription();

        config()->set('billing.gateway_mode', 'real');
        config()->set('billing.active_gateway', 'stripe');
        config()->set('billing.gateways.stripe.webhook_secret', 'whsec_test');

        $this->postJson('/billing/payment/webhook', [
            'subscription_id' => $subscription->id,
            'provider_reference' => 'ref-no-signature',
            'amount' => 100,
        ])->assertStatus(401);
    }

    public function test_webhook_sanitizes_payload_before_storage(): void
    {
        $subscription = $this->createSubscription();

        config()->set('billing.gateway_mode', 'demo');
        config()->set('billing.active_gateway', 'demo');

        $payload = [
            'subscription_id' => $subscription->id,
            'provider_reference' => 'ref-sanitize-1',
            'amount' => 120,
            'successful_amount' => 0,
            'card_number' => '4111111111111111',
            'cvv' => '123',
        ];

        $this->postJson('/billing/payment/webhook', $payload)->assertOk();

        $this->assertDatabaseHas('billing_payment_attempts', [
            'provider_reference' => 'ref-sanitize-1',
        ]);

        $attempt = \App\Models\BillingPaymentAttempt::where('provider_reference', 'ref-sanitize-1')->firstOrFail();
        $this->assertArrayNotHasKey('card_number', $attempt->raw_response ?? []);
        $this->assertArrayNotHasKey('cvv', $attempt->raw_response ?? []);
    }

    private function createSubscription(): BillingSubscription
    {
        $plan = BillingPlan::create([
            'name' => 'Test Plan',
            'description' => 'Test',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'currency' => 'KES',
            'is_active' => true,
        ]);

        return BillingSubscription::create([
            'billing_plan_id' => $plan->id,
            'customer_name' => 'Gateway User',
            'customer_phone' => '0700000000',
            'customer_email' => 'gateway@example.com',
            'service_address' => 'Nairobi',
            'status' => 'pending_verification',
            'provider_name' => 'demo',
        ]);
    }
}
