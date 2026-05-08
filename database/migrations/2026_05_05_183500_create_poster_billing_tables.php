<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->enum('billing_cycle', ['monthly', 'weekly', 'daily']);
            $table->string('currency', 3)->default('KES');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('billing_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('billing_plan_id')->constrained('billing_plans')->cascadeOnDelete();
            $table->nullableMorphs('billable');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email');
            $table->text('service_address');
            $table->enum('status', ['pending_verification', 'active', 'past_due', 'suspended', 'cancelled'])->default('pending_verification');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('next_billing_at')->nullable();
            $table->timestamp('last_billed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('provider_name')->nullable();
            $table->string('provider_customer_token')->nullable();
            $table->string('provider_card_token')->nullable();
            $table->string('card_brand')->nullable();
            $table->string('card_last_four', 4)->nullable();
            $table->string('card_exp_month', 2)->nullable();
            $table->string('card_exp_year', 4)->nullable();
            $table->timestamp('card_verified_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_subscription_id')->constrained('billing_subscriptions')->cascadeOnDelete();
            $table->string('invoice_number')->unique();
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            $table->decimal('amount_due', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('balance', 12, 2);
            $table->string('currency', 3)->default('KES');
            $table->enum('status', ['unpaid', 'partially_paid', 'paid', 'failed', 'cancelled'])->default('unpaid');
            $table->timestamp('due_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_subscription_id')->constrained('billing_subscriptions')->cascadeOnDelete();
            $table->foreignId('billing_invoice_id')->nullable()->constrained('billing_invoices')->nullOnDelete();
            $table->enum('attempt_type', ['initial_verification', 'full_charge', 'partial_charge', 'retry']);
            $table->decimal('attempted_amount', 12, 2);
            $table->decimal('successful_amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('KES');
            $table->enum('status', ['pending', 'successful', 'failed'])->default('pending');
            $table->string('provider_name')->nullable();
            $table->string('provider_reference')->nullable();
            $table->string('provider_response_code')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('attempted_at');
            $table->json('raw_response')->nullable();
            $table->timestamps();

            $table->index(['billing_subscription_id', 'attempted_at'], 'bpa_sub_attempted_idx');
            $table->index(['provider_name', 'provider_reference'], 'bpa_provider_ref_idx');
        });

        Schema::create('billing_payment_mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_subscription_id')->unique()->constrained('billing_subscriptions')->cascadeOnDelete();
            $table->string('customer_email');
            $table->string('customer_phone');
            $table->longText('mandate_text');
            $table->timestamp('accepted_at');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_payment_mandates');
        Schema::dropIfExists('billing_payment_attempts');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('billing_subscriptions');
        Schema::dropIfExists('billing_plans');
    }
};
