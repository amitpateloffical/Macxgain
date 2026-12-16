<?php

namespace App\Support;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Redis-backed Prometheus metrics for API requests (Grafana-ready).
 */
class ApiMetrics
{
    public static function record(string $method, string $route, int $status, float $seconds): void
    {
        if (!config('metrics.enabled', true)) {
            return;
        }

        $method = strtoupper($method);
        $route = self::normalizeRoute($route);
        $status = max(0, (int) $status);
        $seconds = max(0.0, $seconds);
        $prefix = (string) config('metrics.redis_prefix', 'api_metrics');

        try {
            $redis = Redis::connection();

            $reqKey = "{$method}|{$route}|{$status}";
            $redis->hincrby("{$prefix}:requests", $reqKey, 1);

            $durKey = "{$method}|{$route}";
            $redis->hincrbyfloat("{$prefix}:duration_sum", $durKey, $seconds);
            $redis->hincrby("{$prefix}:duration_count", $durKey, 1);

            $buckets = config('metrics.buckets', []);
            foreach ($buckets as $le) {
                if ($seconds <= (float) $le) {
                    $redis->hincrby("{$prefix}:duration_bucket", "{$durKey}|{$le}", 1);
                }
            }
            // +Inf
            $redis->hincrby("{$prefix}:duration_bucket", "{$durKey}|+Inf", 1);

            if ($status >= 400) {
                $class = $status >= 500 ? '5xx' : '4xx';
                $redis->hincrby("{$prefix}:errors", "{$method}|{$route}|{$class}", 1);
            }

            $slow = (float) config('metrics.slow_seconds', 5);
            if ($seconds >= $slow || in_array($status, [408, 504], true)) {
                $redis->hincrby("{$prefix}:slow", $durKey, 1);
            }
        } catch (Throwable $e) {
            // Never break API responses because of metrics
            report($e);
        }
    }

    public static function normalizeRoute(string $route): string
    {
        $route = '/' . ltrim(trim($route), '/');
        if ($route === '/') {
            return 'unknown';
        }
        // Collapse numeric IDs / UUIDs to keep Prometheus cardinality low
        $route = preg_replace('#/\d+(?=/|$)#', '/{id}', $route) ?? $route;
        $route = preg_replace(
            '#[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}#',
            '{uuid}',
            $route
        ) ?? $route;
        // Only padded base64 segments (e.g. update-profile/MQ==) — not normal words
        $route = preg_replace('#/[A-Za-z0-9+/]{4,}={1,2}(?=/|$)#', '/{encoded}', $route) ?? $route;

        return substr($route, 0, 180);
    }

    public static function renderPrometheus(): string
    {
        $prefix = (string) config('metrics.redis_prefix', 'api_metrics');
        $lines = [];

        $lines[] = '# HELP api_http_requests_total Total API HTTP requests';
        $lines[] = '# TYPE api_http_requests_total counter';
        foreach (self::hgetallSafe("{$prefix}:requests") as $key => $val) {
            [$method, $route, $status] = array_pad(explode('|', $key, 3), 3, '');
            $lines[] = sprintf(
                'api_http_requests_total{method="%s",route="%s",status="%s"} %s',
                self::esc($method),
                self::esc($route),
                self::esc($status),
                $val
            );
        }

        $lines[] = '# HELP api_http_errors_total API HTTP errors by class (4xx/5xx)';
        $lines[] = '# TYPE api_http_errors_total counter';
        foreach (self::hgetallSafe("{$prefix}:errors") as $key => $val) {
            [$method, $route, $class] = array_pad(explode('|', $key, 3), 3, '');
            $lines[] = sprintf(
                'api_http_errors_total{method="%s",route="%s",class="%s"} %s',
                self::esc($method),
                self::esc($route),
                self::esc($class),
                $val
            );
        }

        $lines[] = '# HELP api_http_slow_requests_total API requests slower than threshold or 408/504';
        $lines[] = '# TYPE api_http_slow_requests_total counter';
        foreach (self::hgetallSafe("{$prefix}:slow") as $key => $val) {
            [$method, $route] = array_pad(explode('|', $key, 2), 2, '');
            $lines[] = sprintf(
                'api_http_slow_requests_total{method="%s",route="%s"} %s',
                self::esc($method),
                self::esc($route),
                $val
            );
        }

        $sums = self::hgetallSafe("{$prefix}:duration_sum");
        $counts = self::hgetallSafe("{$prefix}:duration_count");

        $lines[] = '# HELP api_http_request_duration_seconds API request latency';
        $lines[] = '# TYPE api_http_request_duration_seconds histogram';
        $bucketMap = [];
        foreach (self::hgetallSafe("{$prefix}:duration_bucket") as $key => $val) {
            // method|route|le
            $parts = explode('|', $key);
            if (count($parts) < 3) {
                continue;
            }
            $le = array_pop($parts);
            $method = array_shift($parts);
            $route = implode('|', $parts);
            $bucketMap["{$method}|{$route}"][$le] = $val;
        }

        $bucketList = array_map('strval', config('metrics.buckets', []));
        $bucketList[] = '+Inf';

        foreach ($counts as $durKey => $count) {
            [$method, $route] = array_pad(explode('|', $durKey, 2), 2, '');
            $sum = (float) ($sums[$durKey] ?? 0);
            $buckets = $bucketMap[$durKey] ?? [];
            foreach ($bucketList as $le) {
                $c = (float) ($buckets[$le] ?? 0);
                $lines[] = sprintf(
                    'api_http_request_duration_seconds_bucket{method="%s",route="%s",le="%s"} %s',
                    self::esc($method),
                    self::esc($route),
                    self::esc($le),
                    $c
                );
            }
            $lines[] = sprintf(
                'api_http_request_duration_seconds_sum{method="%s",route="%s"} %s',
                self::esc($method),
                self::esc($route),
                $sum
            );
            $lines[] = sprintf(
                'api_http_request_duration_seconds_count{method="%s",route="%s"} %s',
                self::esc($method),
                self::esc($route),
                $count
            );
        }

        // Flat gauges — easy Grafana tables (hits + avg latency + error rate per API)
        $lines[] = '# HELP api_http_hits_total Total hits per API (all statuses)';
        $lines[] = '# TYPE api_http_hits_total gauge';
        $lines[] = '# HELP api_http_avg_latency_seconds Average latency per API';
        $lines[] = '# TYPE api_http_avg_latency_seconds gauge';
        $lines[] = '# HELP api_http_error_ratio Error ratio per API (0-1)';
        $lines[] = '# TYPE api_http_error_ratio gauge';

        $reqAll = self::hgetallSafe("{$prefix}:requests");
        $hitsByRoute = [];
        $errByRoute = [];
        foreach ($reqAll as $key => $val) {
            [$method, $route, $status] = array_pad(explode('|', $key, 3), 3, '');
            $rk = "{$method}|{$route}";
            $hitsByRoute[$rk] = ($hitsByRoute[$rk] ?? 0) + (float) $val;
            if ((int) $status >= 400) {
                $errByRoute[$rk] = ($errByRoute[$rk] ?? 0) + (float) $val;
            }
        }
        foreach ($hitsByRoute as $rk => $hits) {
            [$method, $route] = array_pad(explode('|', $rk, 2), 2, '');
            $lines[] = sprintf(
                'api_http_hits_total{method="%s",route="%s"} %s',
                self::esc($method),
                self::esc($route),
                $hits
            );
            $count = (float) ($counts[$rk] ?? 0);
            $sum = (float) ($sums[$rk] ?? 0);
            $avg = $count > 0 ? ($sum / $count) : 0;
            $lines[] = sprintf(
                'api_http_avg_latency_seconds{method="%s",route="%s"} %s',
                self::esc($method),
                self::esc($route),
                $avg
            );
            $errs = (float) ($errByRoute[$rk] ?? 0);
            $lines[] = sprintf(
                'api_http_error_ratio{method="%s",route="%s"} %s',
                self::esc($method),
                self::esc($route),
                $hits > 0 ? ($errs / $hits) : 0
            );
        }

        // Full API catalog from Laravel route list (even if never hit)
        $lines[] = '# HELP api_route_registered Registered API routes (1 = exists in app)';
        $lines[] = '# TYPE api_route_registered gauge';
        $registered = 0;
        foreach (self::registeredApiRoutes() as [$method, $route]) {
            $lines[] = sprintf(
                'api_route_registered{method="%s",route="%s"} 1',
                self::esc($method),
                self::esc($route)
            );
            $registered++;
        }
        $lines[] = '# HELP api_routes_registered_count Count of registered API routes';
        $lines[] = '# TYPE api_routes_registered_count gauge';
        $lines[] = 'api_routes_registered_count ' . $registered;

        $lines[] = '# HELP api_metrics_scrape_ok Metrics exporter healthy';
        $lines[] = '# TYPE api_metrics_scrape_ok gauge';
        $lines[] = 'api_metrics_scrape_ok 1';

        return implode("\n", $lines) . "\n";
    }

    /** @return array<int, array{0:string,1:string}> */
    private static function registeredApiRoutes(): array
    {
        $out = [];
        $seen = [];
        try {
            foreach (Route::getRoutes() as $route) {
                $action = $route->getAction();
                $prefix = (string) ($action['prefix'] ?? '');
                $uri = (string) $route->uri();
                $middleware = $route->gatherMiddleware();

                $isApi = $prefix === 'api'
                    || str_starts_with($prefix, 'api/')
                    || str_starts_with($uri, 'api/')
                    || str_starts_with($uri, 'api')
                    || in_array('api', $middleware, true);

                if (!$isApi) {
                    continue;
                }

                $full = $uri;
                if ($prefix !== '' && !str_starts_with($uri, $prefix)) {
                    $full = trim($prefix, '/') . '/' . ltrim($uri, '/');
                }
                $full = '/' . ltrim($full, '/');
                $full = preg_replace('#^/api/api/#', '/api/', $full) ?? $full;
                if (!str_starts_with($full, '/api')) {
                    $full = '/api/' . ltrim($full, '/');
                }
                $full = self::normalizeRoute($full);

                foreach ($route->methods() as $method) {
                    if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                        continue;
                    }
                    $key = $method . '|' . $full;
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $out[] = [$method, $full];
                }
            }
        } catch (Throwable $e) {
            // ignore
        }

        usort($out, fn ($a, $b) => [$a[1], $a[0]] <=> [$b[1], $b[0]]);

        return $out;
    }

    /** Compact JSON for local checks / Grafana Infinity or JSON datasource. */
    public static function summary(): array
    {
        $prefix = (string) config('metrics.redis_prefix', 'api_metrics');
        $requests = self::hgetallSafe("{$prefix}:requests");
        $errors = self::hgetallSafe("{$prefix}:errors");
        $slow = self::hgetallSafe("{$prefix}:slow");
        $sums = self::hgetallSafe("{$prefix}:duration_sum");
        $counts = self::hgetallSafe("{$prefix}:duration_count");

        $byRoute = [];
        foreach ($requests as $key => $val) {
            [$method, $route, $status] = array_pad(explode('|', $key, 3), 3, '');
            $rk = "{$method} {$route}";
            $byRoute[$rk] ??= [
                'method' => $method,
                'route' => $route,
                'requests' => 0,
                'errors_4xx' => 0,
                'errors_5xx' => 0,
                'slow' => 0,
                'avg_latency_ms' => null,
            ];
            $byRoute[$rk]['requests'] += (int) $val;
            $code = (int) $status;
            if ($code >= 500) {
                $byRoute[$rk]['errors_5xx'] += (int) $val;
            } elseif ($code >= 400) {
                $byRoute[$rk]['errors_4xx'] += (int) $val;
            }
        }

        foreach ($errors as $key => $val) {
            [$method, $route, $class] = array_pad(explode('|', $key, 3), 3, '');
            $rk = "{$method} {$route}";
            if (!isset($byRoute[$rk])) {
                continue;
            }
            if ($class === '5xx') {
                $byRoute[$rk]['errors_5xx'] = max($byRoute[$rk]['errors_5xx'], (int) $val);
            }
            if ($class === '4xx') {
                $byRoute[$rk]['errors_4xx'] = max($byRoute[$rk]['errors_4xx'], (int) $val);
            }
        }

        foreach ($slow as $key => $val) {
            [$method, $route] = array_pad(explode('|', $key, 2), 2, '');
            $rk = "{$method} {$route}";
            if (isset($byRoute[$rk])) {
                $byRoute[$rk]['slow'] = (int) $val;
            }
        }

        foreach ($counts as $durKey => $count) {
            [$method, $route] = array_pad(explode('|', $durKey, 2), 2, '');
            $rk = "{$method} {$route}";
            $count = (float) $count;
            $sum = (float) ($sums[$durKey] ?? 0);
            if (isset($byRoute[$rk]) && $count > 0) {
                $byRoute[$rk]['avg_latency_ms'] = round(($sum / $count) * 1000, 2);
                $byRoute[$rk]['error_rate'] = $byRoute[$rk]['requests'] > 0
                    ? round((($byRoute[$rk]['errors_4xx'] + $byRoute[$rk]['errors_5xx']) / $byRoute[$rk]['requests']) * 100, 2)
                    : 0;
            }
        }

        $routes = array_values($byRoute);
        usort($routes, fn ($a, $b) => ($b['requests'] ?? 0) <=> ($a['requests'] ?? 0));

        return [
            'generated_at' => now()->toIso8601String(),
            'slow_threshold_seconds' => (float) config('metrics.slow_seconds', 5),
            'routes' => $routes,
            'totals' => [
                'requests' => array_sum(array_column($routes, 'requests')),
                'errors_4xx' => array_sum(array_column($routes, 'errors_4xx')),
                'errors_5xx' => array_sum(array_column($routes, 'errors_5xx')),
                'slow' => array_sum(array_column($routes, 'slow')),
            ],
        ];
    }

    public static function reset(): void
    {
        $prefix = (string) config('metrics.redis_prefix', 'api_metrics');
        try {
            $redis = Redis::connection();
            foreach (['requests', 'errors', 'slow', 'duration_sum', 'duration_count', 'duration_bucket'] as $suffix) {
                $redis->del("{$prefix}:{$suffix}");
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function hgetallSafe(string $key): array
    {
        try {
            $data = Redis::connection()->hgetall($key);
            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function esc(string $value): string
    {
        return str_replace(['\\', "\n", '"'], ['\\\\', '\\n', '\\"'], $value);
    }
}
