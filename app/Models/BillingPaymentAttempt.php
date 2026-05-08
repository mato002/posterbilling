<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingPaymentAttempt extends Model
{
    use HasFactory;

    protected $table = 'billing_payment_attempts';

    protected $fillable = [
        'billing_subscription_id',
        'billing_invoice_id',
        'attempt_type',
        'attempted_amount',
        'successful_amount',
        'currency',
        'status',
        'provider_name',
        'provider_reference',
        'provider_response_code',
        'failure_reason',
        'attempted_at',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'attempted_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BillingSubscription::class, 'billing_subscription_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'billing_invoice_id');
    }
}
