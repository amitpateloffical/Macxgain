<?php

return [

    'enabled' => (bool) env('METRICS_ENABLED', true),

    /*
    | Bearer / query token for scraping /metrics (leave empty to allow in local only).
    | Header: Authorization: Bearer <token>  OR  ?token=
    */
    'token' => env('METRICS_TOKEN', ''),

    'redis_prefix' => env('METRICS_REDIS_PREFIX', 'api_metrics'),

    /** Seconds — requests slower than this count as "slow/timeout-ish" */
    'slow_seconds' => (float) env('METRICS_SLOW_SECONDS', 5),

    /** Histogram buckets (seconds) for latency */
    'buckets' => [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10, 30],

];
