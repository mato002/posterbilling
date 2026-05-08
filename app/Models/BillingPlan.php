<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPlan extends Model
{
    use HasFactory;

    protected $table = 'billing_plans';

    protected $fillable = [
        'name',
        'description',
        'price',
        'billing_cycle',
        'currency',
        'is_active',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BillingSubscription::class);
    }
}
