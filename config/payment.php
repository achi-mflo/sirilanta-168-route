<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Card processing fee (fraction)
    |--------------------------------------------------------------------------
    */
    'fee_percent' => (float) env('PAYMENT_FEE_PERCENT', 0.045),

    /*
    |--------------------------------------------------------------------------
    | Fallback redirect after hosted / 2C2P return when return_url is missing
    | Prefix is concatenated with invoice number.
    |--------------------------------------------------------------------------
    */
    'response_frontend' => env('PAYMENT_RESPONSE_FRONTEND', ''),

    /*
    |--------------------------------------------------------------------------
    | Allowed return_url hosts (comma-separated). Empty = allow any http(s) URL.
    |--------------------------------------------------------------------------
    */
    'return_url_allowlist' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('PAYMENT_RETURN_URL_ALLOWLIST', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Optional wallet top-up embed base (sirilanta-admin)
    |--------------------------------------------------------------------------
    */
    'topup_url' => env('PAYMENT_TOPUP_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Webhook called when wallet top-up payment succeeds (JSON POST)
    |--------------------------------------------------------------------------
    */
    'topup_webhook_url' => env('PAYMENT_TOPUP_WEBHOOK_URL', ''),
    'topup_webhook_key' => env('PAYMENT_TOPUP_WEBHOOK_KEY', ''),

];
