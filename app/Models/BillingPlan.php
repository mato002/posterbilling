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
        'use_custom_partial_collection',
        'minimum_partial_amount',
        'fallback_percentages',
        'fallback_fixed_amounts',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'use_custom_partial_collection' => 'boolean',
            'minimum_partial_amount' => 'decimal:2',
            'fallback_percentages' => 'array',
            'fallback_fixed_amounts' => 'array',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BillingSubscription::class);
    }
}
