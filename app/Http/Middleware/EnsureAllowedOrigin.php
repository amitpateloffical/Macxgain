<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block API use from localhost / other sites.
 * Production: only https://good-trade.online (and configured origins).
 */
class EnsureAllowedOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return $next($request);
        }

        foreach (config('security.origin_check_except', []) as $pattern) {
            if ($request->is($pattern) || $request->is(ltrim($pattern, '/'))) {
                return $next($request);
            }
        }

        // Server-side workers (ws-server, cron) hitting nginx on this host
        if ($this->isInternalRequest($request)) {
            return $next($request);
        }

        // Official Flutter / native app (no browser Origin)
        if ($this->isMobileAppRequest($request)) {
            return $next($request);
        }

        $allowed = $this->allowedOrigins();
        $origin = $this->normalizeOrigin($request->headers->get('Origin'));
        $refererOrigin = $this->originFromReferer($request->headers->get('Referer'));
        $secFetchSite = strtolower((string) $request->headers->get('Sec-Fetch-Site', ''));

        // Browser call from an allowed page (SPA / WebView)
        if ($origin !== null && $this->isAllowed($origin, $allowed)) {
            return $next($request);
        }

        // Some same-origin GETs omit Origin but send Referer / Sec-Fetch-Site
        if ($refererOrigin !== null && $this->isAllowed($refererOrigin, $allowed)) {
            return $next($request);
        }

        if (in_array($secFetchSite, ['same-origin', 'same-site'], true) && $this->hostIsAllowed($request, $allowed)) {
            return $next($request);
        }

        // Foreign Origin explicitly present (e.g. localhost → production API)
        if ($origin !== null) {
            return $this->deny($origin);
        }

        // No Origin/Referer (curl, Postman, scripts) — block in non-local
        if (!app()->environment('local')) {
            return $this->deny('missing-origin');
        }

        return $next($request);
    }

    private function allowedOrigins(): array
    {
        $allowed = config('security.allowed_origins', []);

        if (app()->environment('local')) {
            $allowed = array_merge($allowed, [
                'http://localhost',
                'http://localhost:5173',
                'http://localhost:8000',
                'http://127.0.0.1',
                'http://127.0.0.1:5173',
                'http://127.0.0.1:8000',
            ]);
        }

        return array_values(array_unique(array_filter($allowed)));
    }

    private function isAllowed(string $origin, array $allowed): bool
    {
        return in_array($origin, $allowed, true);
    }

    private function hostIsAllowed(Request $request, array $allowed): bool
    {
        $host = strtolower($request->getHost());
        foreach ($allowed as $origin) {
            $allowedHost = parse_url($origin, PHP_URL_HOST);
            if ($allowedHost && strtolower($allowedHost) === $host) {
                return true;
            }
        }
        return false;
    }

    private function normalizeOrigin(?string $origin): ?string
    {
        if ($origin === null || $origin === '' || strtolower($origin) === 'null') {
            return null;
        }
        $origin = rtrim(trim($origin), '/');
        $parts = parse_url($origin);
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $norm = strtolower($parts['scheme']) . '://' . strtolower($parts['host']);
        if (!empty($parts['port'])) {
            $norm .= ':' . $parts['port'];
        }
        return $norm;
    }

    private function originFromReferer(?string $referer): ?string
    {
        if ($referer === null || $referer === '') {
            return null;
        }
        $parts = parse_url($referer);
        if (empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $norm = strtolower($parts['scheme']) . '://' . strtolower($parts['host']);
        if (!empty($parts['port'])) {
            $norm .= ':' . $parts['port'];
        }
        return $norm;
    }

    private function isMobileAppRequest(Request $request): bool
    {
        $expected = (string) config('security.mobile_app_key', '');
        if ($expected === '') {
            return false;
        }

        $client = strtolower(trim((string) $request->headers->get('X-App-Client', '')));
        $provided = (string) $request->headers->get('X-App-Key', '');

        return $client === 'mobile' && hash_equals($expected, $provided);
    }

    private function isInternalRequest(Request $request): bool
    {
        $ip = (string) $request->ip();
        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return true;
        }

        // When ws-server calls https://good-trade.online from the same VPS,
        // nginx often sees the server's own public IP as the client.
        $serverAddr = (string) ($request->server('SERVER_ADDR') ?? '');
        if ($serverAddr !== '' && $ip === $serverAddr) {
            return true;
        }

        $hostIps = [];
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            $resolved = gethostbynamel($host) ?: [];
            $hostIps = array_merge($hostIps, $resolved);
        }
        $hostIps[] = '200.97.185.215';

        return in_array($ip, array_unique($hostIps), true);
    }

    private function deny(string $reason): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'Requests are only allowed from the official website.',
            'code' => 'ORIGIN_DENIED',
        ], 403);
    }
}
