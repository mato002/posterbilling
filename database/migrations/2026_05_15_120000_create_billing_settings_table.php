<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('partial_billing_enabled')->default(true);
            $table->decimal('minimum_partial_amount', 12, 2)->default(50);
            $table->json('fallback_percentages')->nullable();
            $table->json('fallback_fixed_amounts')->nullable();
            $table->unsignedSmallInteger('max_daily_attempts_per_subscription')->default(5);
            $table->unsignedSmallInteger('suspend_after_days_past_due')->default(7);
            $table->boolean('allow_service_on_partial_payment')->default(false);
            $table->string('currency', 3)->default('KES');
            $table->timestamps();
        });

        Schema::table('billing_plans', function (Blueprint $table) {
            $table->boolean('use_custom_partial_collection')->default(false)->after('is_active');
            $table->decimal('minimum_partial_amount', 12, 2)->nullable()->after('use_custom_partial_collection');
            $table->json('fallback_percentages')->nullable()->after('minimum_partial_amount');
            $table->json('fallback_fixed_amounts')->nullable()->after('fallback_percentages');
        });
    }

    public function down(): void
    {
        Schema::table('billing_plans', function (Blueprint $table) {
            $table->dropColumn([
                'use_custom_partial_collection',
                'minimum_partial_amount',
                'fallback_percentages',
                'fallback_fixed_amounts',
            ]);
        });

        Schema::dropIfExists('billing_settings');
    }
};
