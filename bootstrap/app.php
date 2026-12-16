<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust proxies for HTTPS detection
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'allowed.origin' => \App\Http\Middleware\EnsureAllowedOrigin::class,
        ]);
        // Block API calls from localhost / other sites (only good-trade.online)
        // Record per-route latency / error metrics for Grafana
        $middleware->api(prepend: [
            // Metrics outermost so origin-denied / auth failures still count
            \App\Http\Middleware\RecordApiMetrics::class,
            \App\Http\Middleware\EnsureAllowedOrigin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
