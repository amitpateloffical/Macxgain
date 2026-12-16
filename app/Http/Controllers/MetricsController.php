<?php

namespace App\Http\Controllers;

use App\Support\ApiMetrics;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class MetricsController extends Controller
{
    public function prometheus(Request $request): Response
    {
        if ($deny = $this->authorizeScrape($request)) {
            return $deny;
        }

        $body = ApiMetrics::renderPrometheus();

        return response($body, 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function summary(Request $request): SymfonyResponse
    {
        if ($deny = $this->authorizeScrape($request)) {
            return $deny;
        }

        return response()->json([
            'success' => true,
            'data' => ApiMetrics::summary(),
        ]);
    }

    public function reset(Request $request): SymfonyResponse
    {
        if ($deny = $this->authorizeScrape($request)) {
            return $deny;
        }

        if (!app()->environment('local') && !(bool) ($request->user('api')?->is_admin ?? false)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        ApiMetrics::reset();

        return response()->json(['success' => true, 'message' => 'Metrics counters reset']);
    }

    private function authorizeScrape(Request $request): ?SymfonyResponse
    {
        $configured = (string) config('metrics.token', '');

        // Local without token: open for Grafana/Prometheus on laptop
        if ($configured === '' && app()->environment('local')) {
            return null;
        }

        if ($configured === '') {
            return response('Metrics token not configured', 403)
                ->header('Content-Type', 'text/plain; charset=utf-8');
        }

        $given = (string) ($request->bearerToken() ?: $request->query('token', ''));
        if (!hash_equals($configured, $given)) {
            return response('Unauthorized', 401)
                ->header('Content-Type', 'text/plain; charset=utf-8');
        }

        return null;
    }
}
