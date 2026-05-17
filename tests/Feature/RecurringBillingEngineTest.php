<?php

namespace Tests\Feature;

use App\Models\BillingPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringBillingEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_generic_subscription_without_raw_card_data(): void
    {
        $plan = BillingPlan::create([
            'name' => 'Generic Monthly',
            'description' => 'Reusable billing plan',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'currency' => 'KES',
            'is_active' => true,
        ]);

        $this->post('/billing/subscribe', [
            'billing_plan_id' => $plan->id,
            'customer_name' => 'Jane Doe',
            'customer_phone' => '0700000000',
            'customer_email' => 'jane@example.com',
            'address_line_1' => '123 Test Street',
            'city' => 'Nairobi',
            'postal_code' => '00100',
            'billable_type' => 'App\\Models\\Order',
            'billable_id' => 44,
            'accept_mandate' => 1,
            'demo_mode' => 'success',
            'demo_charge_mode' => 'success',
        ])->assertRedirect();

        $this->assertDatabaseHas('billing_subscriptions', [
            'customer_email' => 'jane@example.com',
            'billable_type' => 'App\\Models\\Order',
            'billable_id' => 44,
            'status' => 'pending_verification',
            'service_address' => "123 Test Street\nNairobi, 00100",
        ]);
    }
}
