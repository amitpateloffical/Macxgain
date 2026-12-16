<?php

namespace App\Http\Middleware;

use App\Support\ApiMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordApiMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('metrics.enabled', true)) {
            return $next($request);
        }

        // Don't measure the exporter itself
        if ($request->is('metrics') || $request->is('api/metrics') || $request->is('api/metrics/*')) {
            return $next($request);
        }

        $start = microtime(true);
        $response = $next($request);
        $seconds = microtime(true) - $start;

        try {
            // Use request path (includes /api) then swap route params → {name}
            $uri = '/' . ltrim($request->path(), '/');
            $route = $request->route();
            if ($route) {
                foreach ($route->parameters() as $name => $value) {
                    if (is_object($value) && method_exists($value, 'getKey')) {
                        $value = $value->getKey();
                    }
                    if (is_scalar($value) && $value !== '' && $value !== null) {
                        $uri = preg_replace(
                            '#/' . preg_quote((string) $value, '#') . '(?=/|$)#',
                            '/{' . $name . '}',
                            $uri,
                            1
                        ) ?? $uri;
                    }
                }
            }

            ApiMetrics::record(
                $request->method(),
                $uri,
                $response->getStatusCode(),
                $seconds
            );
        } catch (Throwable $e) {
            // ignore
        }

        return $response;
    }
}
