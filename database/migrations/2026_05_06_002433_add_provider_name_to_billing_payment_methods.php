<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('billing_payment_methods', function (Blueprint $table) {
            $table->string('provider_name')->nullable()->after('billing_subscription_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billing_payment_methods', function (Blueprint $table) {
            $table->dropColumn('provider_name');
        });
    }
};
