<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Postback Shared Secret
    |--------------------------------------------------------------------------
    | This secret token must match the value sent by the ad network in the
    | `secret` query parameter. Never accept a postback without validating this.
    |
    */
    'secret' => env('POSTBACK_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | HMAC Signature Verification (more secure alternative to plain secret)
    |--------------------------------------------------------------------------
    | When enabled, the `sig` query parameter must be a valid HMAC-SHA256
    | signature of the canonical query string (without `sig` itself).
    |
    | sig = hash_hmac('sha256', 'code=xxx&revenue=10&currency=EUR', HMAC_SECRET)
    |
    */
    'use_hmac'    => env('POSTBACK_USE_HMAC', false),
    'hmac_secret' => env('POSTBACK_HMAC_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | IP Whitelist
    |--------------------------------------------------------------------------
    | Comma-separated list of allowed IP addresses.
    | Leave empty to allow all IPs (only secret/HMAC is checked).
    |
    | Example: POSTBACK_ALLOWED_IPS=1.2.3.4,5.6.7.8
    |
    */
    'allowed_ips' => array_filter(
        array_map('trim', explode(',', env('POSTBACK_ALLOWED_IPS', '')))
    ),

    /*
    |--------------------------------------------------------------------------
    | Open Exchange Rates API
    |--------------------------------------------------------------------------
    */
    'exchange_rate_api_key'  => env('EXCHANGE_RATE_API_KEY', ''),
    'exchange_rate_base_url' => env('EXCHANGE_RATE_BASE_URL', 'https://openexchangerates.org/api'),
];
