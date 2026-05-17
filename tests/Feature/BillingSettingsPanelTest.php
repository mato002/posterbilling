<?php

namespace Tests\Feature;

use App\Models\BillingPlan;
use App\Models\BillingSetting;
use App\Models\User;
use App\Services\RecurringBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingSettingsPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_partial_collection_ladder_from_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('admin.billing.settings.update'), [
                'partial_billing_enabled' => '1',
                'minimum_partial_amount' => '100',
                'fallback_percentages' => '75, 50',
                'fallback_fixed_amounts' => "100000\n90000\n80000",
                'max_daily_attempts_per_subscription' => 8,
                'suspend_after_days_past_due' => 10,
                'allow_service_on_partial_payment' => '0',
                'currency' => 'KES',
            ])
            ->assertRedirect(route('admin.billing.settings'));

        $setting = BillingSetting::current();
        $this->assertTrue($setting->partial_billing_enabled);
        $this->assertEquals(100000, $setting->fallback_fixed_amounts[0]);
        $this->assertEquals(90000, $setting->fallback_fixed_amounts[1]);
        $this->assertSame(8, $setting->max_daily_attempts_per_subscription);

        $amounts = $setting->computeFallbackAmounts(100000);
        $this->assertTrue(in_array(90000, $amounts, true) || in_array(90000.0, $amounts, true));
        $this->assertTrue(in_array(75000, $amounts, true) || in_array(75000.0, $amounts, true));
    }

    public function test_plan_custom_ladder_overrides_global_settings(): void
    {
        BillingSetting::createFromConfig();

        $plan = BillingPlan::create([
            'name' => 'Premium',
            'price' => 100000,
            'billing_cycle' => 'monthly',
            'currency' => 'KES',
            'is_active' => true,
            'use_custom_partial_collection' => true,
            'minimum_partial_amount' => 5000,
            'fallback_percentages' => null,
            'fallback_fixed_amounts' => [95000, 85000],
        ]);

        $global = BillingSetting::current();
        $planAmounts = $global->computeFallbackAmounts(100000, $plan);
        $globalAmounts = $global->computeFallbackAmounts(100000);

        $this->assertEquals([95000.0, 85000.0], $planAmounts);
        $this->assertNotEquals($planAmounts, $globalAmounts);
    }

    public function test_recurring_billing_service_uses_panel_settings_for_daily_limit(): void
    {
        $setting = BillingSetting::createFromConfig();
        $setting->update(['max_daily_attempts_per_subscription' => 1]);

        $plan = BillingPlan::create([
            'name' => 'Basic',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'currency' => 'KES',
            'is_active' => true,
        ]);

        $subscription = \App\Models\BillingSubscription::create([
            'billing_plan_id' => $plan->id,
            'customer_name' => 'Test User',
            'customer_phone' => '0700000000',
            'customer_email' => 'test@example.com',
            'service_address' => 'Nairobi',
            'status' => 'active',
            'next_billing_at' => now()->subDay(),
            'card_verified_at' => now(),
            'provider_customer_token' => 'tok',
            'provider_card_token' => 'card',
        ]);

        \App\Models\BillingPaymentAttempt::create([
            'billing_subscription_id' => $subscription->id,
            'attempt_type' => 'full_charge',
            'attempted_amount' => 1000,
            'successful_amount' => 0,
            'currency' => 'KES',
            'status' => 'failed',
            'attempted_at' => now(),
        ]);

        $result = app(RecurringBillingService::class)->billSubscription($subscription);

        $this->assertFalse($result['invoice_created']);
        $this->assertFalse($result['full_payment_successful']);
    }
}
