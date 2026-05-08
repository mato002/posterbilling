<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingPaymentMethod extends Model
{
    protected $fillable = [
        'billing_subscription_id',
        'provider_name',
        'provider_customer_token',
        'provider_card_token',
        'authorization_code',
        'card_brand',
        'card_last_four',
        'card_exp_month',
        'card_exp_year',
        'is_default',
        'status',
    ];

    public function subscription()
    {
        return $this->belongsTo(BillingSubscription::class, 'billing_subscription_id');
    }
}
