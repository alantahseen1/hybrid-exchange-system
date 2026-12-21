<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'realmarket' => [
        'base_url' => env('REALMARKET_BASE_URL'),
        'api_key' => env('REALMARKET_API_KEY'),
        'timeout' => 10,
        'retry_attempts' => 2,
        'retry_delay_ms' => 1000,
        // The free plan allows 5,000 requests per month. Retries count too, so stop a little earlier.
        'monthly_limit' => 4900,
    ],

    'exchangerate' => [
        'open_url' => env('EXCHANGERATE_OPEN_URL'),
        'timeout' => 10,
        'retry_attempts' => 2,
        'retry_delay_ms' => 1000,
    ],

];
