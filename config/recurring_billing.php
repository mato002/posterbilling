<?php

return [
    'currency' => 'KES',
    'minimum_partial_amount' => 50,
    'fallback_percentages' => [100, 75, 50, 25],
    'fallback_fixed_amounts' => [500, 200, 100, 50],
    'max_daily_attempts_per_subscription' => 5,
    'suspend_after_days_past_due' => 7,
    'allow_service_on_partial_payment' => false,
    'gateway' => 'demo',
];
