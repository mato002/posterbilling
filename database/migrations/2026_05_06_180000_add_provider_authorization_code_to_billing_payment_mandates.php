<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_payment_mandates', function (Blueprint $table) {
            $table->text('provider_authorization_code')->nullable()->after('mandate_text');
        });
    }

    public function down(): void
    {
        Schema::table('billing_payment_mandates', function (Blueprint $table) {
            $table->dropColumn('provider_authorization_code');
        });
    }
};
