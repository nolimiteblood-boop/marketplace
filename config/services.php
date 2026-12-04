<?php

return [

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

    // STRIPE
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'eur'),
        'platform_fee_percent' => (float) env('STRIPE_PLATFORM_FEE_PERCENT', 10),

        // Pays légal de la plateforme : à configurer après vérification.
        'connect_country' => env('STRIPE_CONNECT_COUNTRY'),
    ],

    'delivery' => [
        'free_threshold_eur' => (float) env('DELIVERY_FREE_THRESHOLD_EUR', 150),
        'origin_code' => env('DELIVERY_ORIGIN_CODE', 'MQ'),
        'timezone' => env('DELIVERY_TIMEZONE', 'America/Martinique'),
        'fx_enabled' => (bool) env('DELIVERY_ECB_FX_ENABLED', false),
        'fx_max_age_hours' => (int) env('DELIVERY_FX_MAX_AGE_HOURS', 120),
        'fedex_origin_postal_code' => env('DELIVERY_FEDEX_ORIGIN_POSTAL_CODE'),
        'fedex_origin_city' => env('DELIVERY_FEDEX_ORIGIN_CITY'),
        'fedex_pickup_type' => env('DELIVERY_FEDEX_PICKUP_TYPE'),
    ],

    'fedex' => [
        'sandbox' => [
            'client_id' => env('FEDEX_SANDBOX_CLIENT_ID'),
            'client_secret' => env('FEDEX_SANDBOX_CLIENT_SECRET'),
            'account_number' => env('FEDEX_SANDBOX_ACCOUNT_NUMBER'),
        ],
        'production' => [
            'client_id' => env('FEDEX_PRODUCTION_CLIENT_ID'),
            'client_secret' => env('FEDEX_PRODUCTION_CLIENT_SECRET'),
            'account_number' => env('FEDEX_PRODUCTION_ACCOUNT_NUMBER'),
        ],
    ],

];
