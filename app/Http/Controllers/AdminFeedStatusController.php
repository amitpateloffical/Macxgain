<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Predis\Client as PredisClient;
use Throwable;

class AdminFeedStatusController extends Controller
{
    /**
     * Feed-worker / ws-server write unprefixed Redis keys.
     * Laravel's default connection adds APP_NAME prefix — bypass it here.
     */
    private function feedRedis(): PredisClient
    {
        static $client = null;
        if ($client instanceof PredisClient) {
            return $client;
        }

        $password = config('database.redis.default.password');
        if ($password === null || $password === '' || $password === 'null') {
            $password = null;
        }

        $client = new PredisClient([
            'scheme' => 'tcp',
            'host' => config('database.redis.default.host', '127.0.0.1'),
            'port' => (int) config('database.redis.default.port', 6379),
            'database' => (int) config('database.redis.default.database', 0),
            'password' => $password,
        ]);

        return $client;
    }

    private const SAMPLE_SYMBOLS = [
        'NIFTY 50',
        'NIFTY BANK',
        'FINNIFTY',
        'RELIANCE',
        'TCS',
        'INFY',
        'HDFCBANK',
        'SBIN',
    ];

    /**
     * Live Upstox feed status for admin Upstox page.
     */
    public function __invoke(): JsonResponse
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (!$user || !$user->is_admin) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $apiKey = $this->apiKeyStatus();

        $raw = null;
        try {
            $raw = $this->feedRedis()->get('upstox:feed:status');
        } catch (Throwable $e) {
            return response()->json([
                'success' => true,
                'feed' => $this->buildFeed('down', false, 0, null, null, null, 'Redis unavailable: '.$e->getMessage(), null, $apiKey),
                'samples' => [],
            ]);
        }

        $status = [];
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $status = $decoded;
            }
        }

        $mode = strtolower((string) ($status['mode'] ?? 'down'));
        if (!in_array($mode, ['wss', 'rest', 'down'], true)) {
            $mode = !empty($status['connected']) ? 'wss' : 'down';
        }

        $lastTickAt = $status['last_tick_at'] ?? null;
        $updatedAt = $status['updated_at'] ?? null;
        $tickAge = $this->ageSeconds($lastTickAt);
        $statusAge = $this->ageSeconds($updatedAt);

        // Worker heartbeat missing/stale → down
        if ($raw === null || $raw === '' || ($statusAge !== null && $statusAge > 90)) {
            $mode = 'down';
        }

        return response()->json([
            'success' => true,
            'feed' => $this->buildFeed(
                $mode,
                (bool) ($status['connected'] ?? false),
                (int) ($status['subscribed'] ?? 0),
                $status['market_status'] ?? null,
                $lastTickAt,
                $updatedAt,
                null,
                $tickAge,
                $apiKey
            ),
            'samples' => $this->sampleTicks(),
        ]);
    }

    private function apiKeyStatus(): array
    {
        $token = trim((string) env('UPSTOX_ANALYTICS_TOKEN', ''));
        if ($token === '') {
            return [
                'valid' => false,
                'label' => 'No',
                'status' => 'missing',
                'message' => 'UPSTOX_ANALYTICS_TOKEN missing in .env',
            ];
        }

        $exp = $this->jwtExp($token);
        if ($exp !== null && $exp < time()) {
            return [
                'valid' => false,
                'label' => 'No',
                'status' => 'expired',
                'message' => 'Token expired — regenerate Analytics Token',
                'expires_at' => date('c', $exp),
            ];
        }

        // Soft live check (cached 60s) — LTP is cheap and proves API auth works
        $cacheKey = 'upstox:api_key:probe';
        try {
            $cached = Redis::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                $probe = json_decode($cached, true);
                if (is_array($probe)) {
                    return $probe + ['expires_at' => $exp ? date('c', $exp) : null];
                }
            }
        } catch (Throwable $e) {
            // ignore cache miss
        }

        $probe = [
            'valid' => true,
            'label' => 'Yes',
            'status' => 'ok',
            'message' => 'Token present' . ($exp ? ' (not expired)' : ''),
            'expires_at' => $exp ? date('c', $exp) : null,
        ];

        try {
            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(8)
                ->get('https://api.upstox.com/v2/market-quote/ltp', [
                    'instrument_key' => 'NSE_INDEX|Nifty 50',
                ]);

            if ($res->status() === 401 || $res->status() === 403) {
                $probe = [
                    'valid' => false,
                    'label' => 'No',
                    'status' => 'rejected',
                    'message' => 'Upstox rejected token (HTTP '.$res->status().')',
                    'expires_at' => $exp ? date('c', $exp) : null,
                ];
            } elseif ($res->successful()) {
                $probe['message'] = 'API key valid — Upstox connected';
                $probe['status'] = 'connected';
            } else {
                // Token may still be fine; treat as present unless clearly auth failure
                $probe['message'] = 'Token present — probe HTTP '.$res->status();
            }

            try {
                Redis::setex($cacheKey, 60, json_encode($probe));
            } catch (Throwable $e) {
                // ignore
            }
        } catch (Throwable $e) {
            $probe['message'] = 'Token present — live probe failed: '.$e->getMessage();
        }

        return $probe;
    }

    private function jwtExp(string $token): ?int
    {
        $parts = explode('.', $token);
        if (count($parts) < 2) {
            return null;
        }
        try {
            $payload = $parts[1];
            $pad = 4 - (strlen($payload) % 4);
            if ($pad < 4) {
                $payload .= str_repeat('=', $pad);
            }
            $json = base64_decode(strtr($payload, '-_', '+/'), true);
            if ($json === false) {
                return null;
            }
            $data = json_decode($json, true);
            if (!is_array($data) || !isset($data['exp'])) {
                return null;
            }

            return (int) $data['exp'];
        } catch (Throwable $e) {
            return null;
        }
    }

    private function buildFeed(
        string $mode,
        bool $connected,
        int $subscribed,
        ?string $marketStatus,
        ?string $lastTickAt,
        ?string $updatedAt,
        ?string $note = null,
        ?int $tickAge = null,
        ?array $apiKey = null
    ): array {
        $wsConnected = $mode === 'wss';
        $restConnected = $mode === 'rest';
        // When WS not up but worker alive (rest/down with heartbeat), show retrying
        $wsRetrying = !$wsConnected && in_array($mode, ['rest', 'down'], true) && ($updatedAt !== null);

        if ($wsConnected) {
            $ws = [
                'status' => 'connected',
                'label' => 'Connected',
                'connected' => true,
                'retrying' => false,
                'hint' => 'WebSocket UP — live ticks from Upstox socket',
            ];
        } elseif ($wsRetrying || $restConnected) {
            $ws = [
                'status' => 'retrying',
                'label' => 'Retrying…',
                'connected' => false,
                'retrying' => true,
                'hint' => 'WS down — worker keep reconnect try kar raha hai',
            ];
        } else {
            $ws = [
                'status' => 'down',
                'label' => 'Not connected',
                'connected' => false,
                'retrying' => false,
                'hint' => 'WebSocket not connected',
            ];
        }

        if ($restConnected) {
            $rest = [
                'status' => 'connected',
                'label' => 'Connected',
                'connected' => true,
                'active' => true,
                'hint' => 'Fallback ON — REST quotes se data aa raha hai',
            ];
        } else {
            $rest = [
                'status' => 'idle',
                'label' => $wsConnected ? 'Standby' : 'Not connected',
                'connected' => false,
                'active' => false,
                'hint' => $wsConnected
                    ? 'WS healthy — REST fallback off'
                    : 'REST fallback abhi active nahi',
            ];
        }

        $summary = match ($mode) {
            'wss' => 'API key OK · WebSocket Connected (green) · REST standby',
            'rest' => 'API key OK · WebSocket Retrying · REST Connected (fallback)',
            default => ($apiKey['valid'] ?? false)
                ? 'Worker/feed down — WS retry / REST nahi chal raha'
                : 'API key invalid — pehle valid Upstox token set karo',
        };

        return [
            'mode' => $mode,
            'label' => match ($mode) {
                'wss' => 'WebSocket',
                'rest' => 'REST Fallback',
                default => 'Feed DOWN',
            },
            'active_source' => match ($mode) {
                'wss' => 'websocket',
                'rest' => 'rest_api',
                default => 'none',
            },
            'active_source_label' => match ($mode) {
                'wss' => 'WebSocket',
                'rest' => 'REST API',
                default => 'None',
            },
            'api_key' => $apiKey ?? [
                'valid' => false,
                'label' => 'No',
                'status' => 'unknown',
                'message' => 'Unknown',
            ],
            'websocket' => $ws,
            'rest' => $rest,
            'summary' => $summary,
            'connected' => $connected,
            'subscribed' => $subscribed,
            'market_status' => $marketStatus,
            'last_tick_at' => $lastTickAt,
            'tick_age_seconds' => $tickAge,
            'updated_at' => $updatedAt,
            'note' => $note,
        ];
    }

    private function sampleTicks(): array
    {
        $out = [];
        try {
            $rows = $this->feedRedis()->hmget('upstox:ticks:latest', self::SAMPLE_SYMBOLS);
        } catch (Throwable $e) {
            return [];
        }

        foreach (self::SAMPLE_SYMBOLS as $i => $symbol) {
            $raw = is_array($rows) ? ($rows[$i] ?? null) : null;
            if (!is_string($raw) || $raw === '') {
                $out[] = [
                    'symbol' => $symbol,
                    'ltp' => null,
                    'change' => null,
                    'change_percent' => null,
                    'timestamp' => null,
                    'data_source' => null,
                    'missing' => true,
                ];
                continue;
            }
            $tick = json_decode($raw, true);
            if (!is_array($tick)) {
                continue;
            }
            $out[] = [
                'symbol' => $symbol,
                'ltp' => $tick['ltp'] ?? null,
                'change' => $tick['change'] ?? null,
                'change_percent' => $tick['change_percent'] ?? null,
                'timestamp' => $tick['timestamp'] ?? null,
                'data_source' => $tick['data_source'] ?? null,
                'market_status' => $tick['market_status'] ?? null,
                'missing' => false,
            ];
        }

        return $out;
    }

    private function ageSeconds(?string $iso): ?int
    {
        if (!is_string($iso) || $iso === '') {
            return null;
        }
        try {
            $ts = strtotime($iso);
            if ($ts === false) {
                return null;
            }

            return max(0, time() - $ts);
        } catch (Throwable $e) {
            return null;
        }
    }
}
