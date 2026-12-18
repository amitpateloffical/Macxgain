<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Allowed browser origins (SPA / WebView)
    |--------------------------------------------------------------------------
    | Only these Origins may call the API in production. Local APP_ENV=local
    | also allows http://localhost* for development.
    */
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'CORS_ALLOWED_ORIGINS',
            'https://good-trade.online,https://www.good-trade.online'
        ))
    ))),

    /*
    |--------------------------------------------------------------------------
    | API paths that skip origin checks (server-to-server)
    |--------------------------------------------------------------------------
    | ws-server.mjs / feed workers call these without a browser Origin.
    */
    'origin_check_except' => [
        'api/market-data/ingest',
        'api/truedata/options/premiums',
        'api/truedata/live-data',
        'api/metrics',
        'api/metrics/*',
        'metrics',
    ],

    /*
    |--------------------------------------------------------------------------
    | Official mobile app (Flutter) — no browser Origin header
    |--------------------------------------------------------------------------
    | Client must send:
    |   X-App-Client: mobile
    |   X-App-Key: <same as MOBILE_APP_KEY>
    */
    'mobile_app_key' => (string) env('MOBILE_APP_KEY', 'gt-mobile-app-v1-goodtrade'),

];

