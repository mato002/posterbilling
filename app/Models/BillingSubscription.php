<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class BillingSubscription extends Model
{
    use HasFactory;

    protected $table = 'billing_subscriptions';

    protected $fillable = [
        'customer_id',
        'billing_plan_id',
        'billable_type',
        'billable_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'service_address',
        'status',
        'starts_at',
        'next_billing_at',
        'last_billed_at',
        'cancelled_at',
        'provider_name',
        'provider_customer_token',
        'provider_card_token',
        'card_brand',
        'card_last_four',
        'card_exp_month',
        'card_exp_year',
        'card_verified_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'next_billing_at' => 'datetime',
            'last_billed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'card_verified_at' => 'datetime',
            'provider_customer_token' => 'encrypted',
            'provider_card_token' => 'encrypted',
            'metadata' => 'array',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BillingPlan::class, 'billing_plan_id');
    }

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class, 'billing_subscription_id');
    }

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(BillingPaymentAttempt::class, 'billing_subscription_id');
    }

    public function mandate(): HasOne
    {
        return $this->hasOne(BillingPaymentMandate::class, 'billing_subscription_id');
    }

    public function currentInvoice(): ?BillingInvoice
    {
        return $this->invoices()->whereIn('status', ['unpaid', 'partially_paid'])->orderByDesc('due_at')->first();
    }

    public function isServiceEligible(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $invoice = $this->currentInvoice();
        if (! $invoice || $invoice->status === 'paid') {
            return true;
        }

        return $invoice->status === 'partially_paid' && (bool) BillingSetting::current()->allow_service_on_partial_payment;
    }
}
