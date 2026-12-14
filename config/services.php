<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'upstox' => [
        'api_key' => env('UPSTOX_API_KEY'),
        'analytics_token' => env('UPSTOX_ANALYTICS_TOKEN'),
        'base_url' => env('UPSTOX_BASE_URL', 'https://api.upstox.com/v2'),
        'v3_base_url' => env('UPSTOX_V3_BASE_URL', 'https://api.upstox.com/v3'),
    ],


    'alphavantage' => [
        'api_key' => env('ALPHAVANTAGE_API_KEY', 'II73DAUC1KB906VM'),
        'base_url' => env('ALPHAVANTAGE_BASE_URL', 'https://www.alphavantage.co/query'),
        'cache_ttl' => env('ALPHAVANTAGE_CACHE_TTL', 300), // 5 minutes cache
    ],

    'office365' => [
        'client_id' => env('O365_CLIENT_ID'),
        'client_secret' => env('O365_CLIENT_SECRET'),
        'redirect' => env('O365_REDIRECT_URI'),
    ],

    'market_ingest' => [
        'token' => env('MARKET_INGEST_TOKEN'),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],

    // Master switch for AI prediction tips (cron + APIs). Set false on prod to pause.
    'ai_predictions' => [
        'enabled' => filter_var(env('AI_PREDICTIONS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],
];

