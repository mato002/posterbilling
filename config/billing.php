<?php

return [
    'currency' => 'KES',
    'minimum_partial_amount' => 50,
    'fallback_percentages' => [100, 75, 50, 25],
    'fallback_fixed_amounts' => [500, 200, 100, 50],
    'max_daily_attempts_per_subscription' => 5,
    'suspend_after_days_past_due' => 7,
    'allow_service_on_partial_payment' => false,

    'gateway_mode' => env('BILLING_GATEWAY_MODE', 'demo'), // demo | real
    'active_gateway' => env('BILLING_ACTIVE_GATEWAY', 'demo'), // demo | flutterwave | paystack | pesapal | dpo | stripe
    'verification_method' => env('BILLING_VERIFICATION_METHOD', 'zero_auth'), // zero_auth | small_auth | first_charge
    'verification_amount' => (float) env('BILLING_VERIFICATION_AMOUNT', 100),
    'auto_void_authorization' => (bool) env('BILLING_AUTO_VOID_AUTHORIZATION', true),
    'require_3ds' => (bool) env('BILLING_REQUIRE_3DS', true),

    /** Public subscribe page: link for "recurring billing terms" (mandate). */
    'terms_url' => env('BILLING_TERMS_URL'),

    'webhook' => [
        'require_signature_in_real_mode' => true,
    ],

    'gateways' => [
        'flutterwave' => [
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
            'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET'),
        ],
        'paystack' => [
            'public_key' => env('PAYSTACK_PUBLIC_KEY'),
            'secret_key' => env('PAYSTACK_SECRET_KEY'),
            'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
            /** Minimum amount in Paystack subunits for the verification initialize call (e.g. 100 = ₦1.00 in kobo). */
            'minimum_verification_subunits' => (int) env('PAYSTACK_MIN_VERIFICATION_SUBUNITS', 100),
            /** Optional comma-separated IPs; empty = do not enforce (Paystack publishes ranges — configure in firewall when possible). */
            'webhook_allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYSTACK_WEBHOOK_ALLOWED_IPS', ''))))),
            'cacert_path' => env('BILLING_CACERT_PATH'),
            'verify_ssl' => filter_var(env('BILLING_HTTP_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
        ],
        'pesapal' => [
            'consumer_key' => env('PESAPAL_CONSUMER_KEY'),
            'consumer_secret' => env('PESAPAL_CONSUMER_SECRET'),
            'webhook_secret' => env('PESAPAL_WEBHOOK_SECRET'),
        ],
        'dpo' => [
            'company_token' => env('DPO_COMPANY_TOKEN'),
            'service_type' => env('DPO_SERVICE_TYPE'),
            'webhook_secret' => env('DPO_WEBHOOK_SECRET'),
        ],
        'stripe' => [
            'public_key' => env('STRIPE_KEY'),
            'secret_key' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],
    ],
];
