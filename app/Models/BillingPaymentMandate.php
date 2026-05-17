<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingPaymentMandate extends Model
{
    use HasFactory;

    protected $table = 'billing_payment_mandates';

    protected $fillable = [
        'billing_subscription_id',
        'customer_email',
        'customer_phone',
        'mandate_text',
        'provider_authorization_code',
        'accepted_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'provider_authorization_code' => 'encrypted',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BillingSubscription::class, 'billing_subscription_id');
    }
}
