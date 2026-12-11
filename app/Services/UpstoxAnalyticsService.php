<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UpstoxAnalyticsService
{
    private ?string $token;
    private string $v2BaseUrl;
    private string $v3BaseUrl;

    /**
     * Common NSE/BSE index & equity instrument keys for Upstox API.
     * Raw Upstox keys (e.g. "NSE_INDEX|Nifty 50" or "NSE_EQ|INE002A01018") are also accepted directly.
     */
    private const INSTRUMENT_MAP = [
        // Major Indices
        'NIFTY 50' => 'NSE_INDEX|Nifty 50',
        'NIFTY' => 'NSE_INDEX|Nifty 50',
        'NIFTY50' => 'NSE_INDEX|Nifty 50',
        'NIFTY BANK' => 'NSE_INDEX|Nifty Bank',
        'BANKNIFTY' => 'NSE_INDEX|Nifty Bank',
        'BANK NIFTY' => 'NSE_INDEX|Nifty Bank',
        'FINNIFTY' => 'NSE_INDEX|Nifty Fin Service',
        'NIFTY FIN SERVICE' => 'NSE_INDEX|Nifty Fin Service',
        'NIFTY FINANCIAL SERVICES' => 'NSE_INDEX|Nifty Fin Service',
        'MIDCPNIFTY' => 'NSE_INDEX|NIFTY MID SELECT',
        'NIFTY NEXT 50' => 'NSE_INDEX|Nifty Next 50',
        'NIFTY MIDCAP 100' => 'NSE_INDEX|NIFTY MIDCAP 100',
        'NIFTY IT' => 'NSE_INDEX|Nifty IT',
        'SENSEX' => 'BSE_INDEX|SENSEX',
        'BANKEX' => 'BSE_INDEX|BANKEX',
        'INDIA VIX' => 'NSE_INDEX|India VIX',

        // Nifty 50 / F&O Equities
        'ADANIENT' => 'NSE_EQ|INE423A01024',
        'ADANIPORTS' => 'NSE_EQ|INE742F01042',
        'APOLLOHOSP' => 'NSE_EQ|INE437A01024',
        'ASIANPAINT' => 'NSE_EQ|INE021A01026',
        'AXISBANK' => 'NSE_EQ|INE238A01034',
        'BAJAJ-AUTO' => 'NSE_EQ|INE917I01010',
        'BAJAJFINSV' => 'NSE_EQ|INE918I01026',
        'BAJFINANCE' => 'NSE_EQ|INE296A01024',
        'BEL' => 'NSE_EQ|INE263A01024',
        'BHARTIARTL' => 'NSE_EQ|INE397D01024',
        'BPCL' => 'NSE_EQ|INE029A01011',
        'BRITANNIA' => 'NSE_EQ|INE216A01030',
        'CIPLA' => 'NSE_EQ|INE059A01026',
        'COALINDIA' => 'NSE_EQ|INE522F01014',
        'DIVISLAB' => 'NSE_EQ|INE361B01024',
        'DRREDDY' => 'NSE_EQ|INE089A01031',
        'EICHERMOT' => 'NSE_EQ|INE066A01021',
        'GRASIM' => 'NSE_EQ|INE047A01021',
        'HCLTECH' => 'NSE_EQ|INE860A01027',
        'HDFCBANK' => 'NSE_EQ|INE040A01034',
        'HDFCLIFE' => 'NSE_EQ|INE795G01014',
        'HEROMOTOCO' => 'NSE_EQ|INE158A01026',
        'HINDALCO' => 'NSE_EQ|INE038A01020',
        'HINDUNILVR' => 'NSE_EQ|INE030A01027',
        'ICICIBANK' => 'NSE_EQ|INE090A01021',
        'INDUSINDBK' => 'NSE_EQ|INE095A01012',
        'INFY' => 'NSE_EQ|INE009A01021',
        'ITC' => 'NSE_EQ|INE154A01025',
        'JSWSTEEL' => 'NSE_EQ|INE019A01038',
        'KOTAKBANK' => 'NSE_EQ|INE237A01028',
        'LT' => 'NSE_EQ|INE018A01030',
        'M&M' => 'NSE_EQ|INE101A01026',
        'MARUTI' => 'NSE_EQ|INE585B01010',
        'NESTLEIND' => 'NSE_EQ|INE239A01024',
        'NTPC' => 'NSE_EQ|INE733E01010',
        'ONGC' => 'NSE_EQ|INE213A01029',
        'POWERGRID' => 'NSE_EQ|INE752E01010',
        'RELIANCE' => 'NSE_EQ|INE002A01018',
        'SBILIFE' => 'NSE_EQ|INE123W01016',
        'SBIN' => 'NSE_EQ|INE062A01020',
        'SHRIRAMFIN' => 'NSE_EQ|INE721A01047',
        'SUNPHARMA' => 'NSE_EQ|INE044A01036',
        'TATACONSUM' => 'NSE_EQ|INE192A01025',
        'TATAMOTORS' => 'NSE_EQ|INE155A01022',
        'TATASTEEL' => 'NSE_EQ|INE081A01020',
        'TCS' => 'NSE_EQ|INE467B01029',
        'TECHM' => 'NSE_EQ|INE669C01036',
        'TITAN' => 'NSE_EQ|INE280A01028',
        'TRENT' => 'NSE_EQ|INE849A01020',
        'ULTRACEMCO' => 'NSE_EQ|INE481G01011',
        'WIPRO' => 'NSE_EQ|INE075A01022',
    ];

    /**
     * Canonical list of primary symbols (indices + up to 250 NSE F&O / EQ stocks)
     * for a single fast Upstox V3 batch quote call (limit 500 keys/request).
     */
    public function getDefaultMarketSymbols(int $limit = 250): array
    {
        $seenKeys = [];
        $symbols = [];

        foreach (self::INSTRUMENT_MAP as $sym => $key) {
            if (!isset($seenKeys[$key])) {
                $seenKeys[$key] = true;
                $symbols[] = $sym;
            }
        }

        // Supplement with additional NSE EQ stocks from Upstox official instruments file (cached 24h)
        foreach ($this->getDynamicNseEquityMap() as $sym => $key) {
            if (count($symbols) >= $limit) {
                break;
            }
            if (!isset($seenKeys[$key])) {
                $seenKeys[$key] = true;
                $symbols[] = $sym;
            }
        }

        return $symbols;
    }

    /**
     * Loads and caches (24h) the full NSE_EQ trading_symbol => instrument_key map
     * from Upstox's official S3 instruments file (~2,000+ NSE stocks).
     */
    public function getDynamicNseEquityMap(): array
    {
        return Cache::remember('upstox_nse_eq_instrument_map_v1', 86400, function () {
            $cacheFile = storage_path('app/upstox_nse_eq_map.json');

            if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 86400) {
                $decoded = json_decode((string) file_get_contents($cacheFile), true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded;
                }
            }

            try {
                $response = Http::timeout(20)->get('https://assets.upstox.com/market-quote/instruments/exchange/NSE.json.gz');
                if (!$response->successful()) {
                    return [];
                }

                $json = @gzdecode($response->body());
                if (!$json) {
                    return [];
                }

                $rows = json_decode($json, true);
                if (!is_array($rows)) {
                    return [];
                }

                $map = [];
                foreach ($rows as $row) {
                    if (($row['segment'] ?? '') === 'NSE_EQ' && ($row['instrument_type'] ?? '') === 'EQ') {
                        $sym = strtoupper(trim((string) ($row['trading_symbol'] ?? '')));
                        $key = (string) ($row['instrument_key'] ?? '');
                        if ($sym !== '' && $key !== '' && !isset($map[$sym])) {
                            $map[$sym] = $key;
                        }
                    }
                }

                if (!empty($map)) {
                    @file_put_contents($cacheFile, json_encode($map));
                }

                return $map;
            } catch (\Throwable $e) {
                Log::warning('UpstoxAnalyticsService: Failed to load NSE instruments map', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    public function __construct()
    {
        $this->token = config('services.upstox.analytics_token');
        $this->v2BaseUrl = rtrim((string) config('services.upstox.base_url', 'https://api.upstox.com/v2'), '/');
        $this->v3BaseUrl = rtrim((string) config('services.upstox.v3_base_url', 'https://api.upstox.com/v3'), '/');
    }

    public function isConfigured(): bool
    {
        return !empty($this->token);
    }

    public function resolveInstrumentKey(string $symbol): ?string
    {
        $trimmed = trim($symbol);
        if ($trimmed === '') {
            return null;
        }

        if (str_contains($trimmed, '|')) {
            return $trimmed;
        }

        $upper = strtoupper($trimmed);
        if (isset(self::INSTRUMENT_MAP[$upper])) {
            return self::INSTRUMENT_MAP[$upper];
        }

        $dynamicMap = $this->getDynamicNseEquityMap();
        return $dynamicMap[$upper] ?? null;
    }

    private function headers(): array
    {
        return [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->token,
        ];
    }

    /**
     * Full Market Quotes V3: GET /v3/market-quote/quotes
     * Supports up to 500 comma-separated instrument keys per request.
     */
    public function getFullMarketQuotes(array $symbols): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'UPSTOX_ANALYTICS_TOKEN is not configured', 'data' => []];
        }

        $keyToSymbol = [];
        foreach ($symbols as $symbol) {
            $key = $this->resolveInstrumentKey((string) $symbol);
            if ($key !== null) {
                $keyToSymbol[$key] = strtoupper(trim((string) $symbol));
            }
        }

        if (empty($keyToSymbol)) {
            return ['success' => false, 'message' => 'No valid Upstox instrument keys resolved', 'data' => []];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(15)
                ->get("{$this->v3BaseUrl}/market-quote/quotes", [
                    'instrument_key' => implode(',', array_keys($keyToSymbol)),
                ]);

            if (!$response->successful()) {
                Log::warning('UpstoxAnalyticsService: Full Market Quotes V3 failed', [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return [
                    'success' => false,
                    'message' => 'Upstox quotes HTTP error: ' . $response->status(),
                    'data' => [],
                ];
            }

            $payload = $response->json();
            $rawData = $payload['data'] ?? [];
            $quotes = [];

            foreach ($rawData as $responseKey => $item) {
                $instrumentToken = $item['instrument_token'] ?? str_replace(':', '|', (string) $responseKey);
                $symbolName = $keyToSymbol[$instrumentToken] ?? ($item['symbol'] ?? $responseKey);
                $ltp = (float) ($item['last_price'] ?? 0);
                $ohlc = $item['ohlc'] ?? [];
                $prevClose = (float) ($item['prev_close_price'] ?? $ohlc['close'] ?? 0);
                $change = isset($item['net_change']) ? (float) $item['net_change'] : ($prevClose > 0 ? $ltp - $prevClose : 0);
                $changePercent = $prevClose > 0 ? ($change / $prevClose) * 100 : 0;

                $quotes[$symbolName] = [
                    'symbol' => $symbolName,
                    'instrument_key' => $instrumentToken,
                    'ltp' => round($ltp, 2),
                    'open' => round((float) ($ohlc['open'] ?? $ltp), 2),
                    'high' => round((float) ($ohlc['high'] ?? $ltp), 2),
                    'low' => round((float) ($ohlc['low'] ?? $ltp), 2),
                    'close' => round((float) ($ohlc['close'] ?? $prevClose), 2),
                    'prev_close' => round($prevClose, 2),
                    'change' => round($change, 2),
                    'change_percent' => round($changePercent, 2),
                    'volume' => (int) ($item['volume'] ?? $ohlc['volume'] ?? 0),
                    'oi' => (int) ($item['oi'] ?? 0),
                    'year_high' => isset($item['year_high']) ? (float) $item['year_high'] : null,
                    'year_low' => isset($item['year_low']) ? (float) $item['year_low'] : null,
                    'timestamp' => now()->toISOString(),
                    'source' => 'Live Market Feed',
                ];
            }

            return [
                'success' => true,
                'data' => $quotes,
                'source' => 'Live Market Feed',
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Throwable $e) {
            Log::error('UpstoxAnalyticsService: getFullMarketQuotes exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Put/Call Option Chain V2: GET /v2/option/chain
     * Accepts YYYY-MM-DD or relative expiry keyword: current_week, next_week, far_week, current_month, next_month, far_month.
     */
    public function getOptionChain(string $symbol, string $expiryDate = 'current_week'): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'UPSTOX_ANALYTICS_TOKEN is not configured', 'data' => []];
        }

        $instrumentKey = $this->resolveInstrumentKey($symbol);
        if (!$instrumentKey) {
            return ['success' => false, 'message' => "Unsupported symbol for Upstox option chain: {$symbol}", 'data' => []];
        }

        // Keywords like current_week are unreliable on some accounts; resolve to a concrete YYYY-MM-DD expiry first
        $resolvedInput = $this->resolveExpiryKeyword($instrumentKey, $expiryDate);
        if ($resolvedInput === null) {
            return ['success' => false, 'message' => "Could not resolve expiry '{$expiryDate}' for {$symbol}", 'data' => []];
        }
        $expiryDate = $resolvedInput;

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(15)
                ->get("{$this->v2BaseUrl}/option/chain", [
                    'instrument_key' => $instrumentKey,
                    'expiry_date' => $expiryDate,
                ]);

            if (!$response->successful()) {
                Log::warning('UpstoxAnalyticsService: Option Chain failed', [
                    'symbol' => $symbol,
                    'instrument_key' => $instrumentKey,
                    'expiry_date' => $expiryDate,
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return [
                    'success' => false,
                    'message' => 'Upstox option chain HTTP error: ' . $response->status(),
                    'data' => [],
                ];
            }

            $payload = $response->json();
            $rows = $payload['data'] ?? [];

            if (empty($rows)) {
                return ['success' => false, 'message' => 'Upstox returned empty option chain', 'data' => []];
            }

            $processed = [];
            $spotPrice = 0.0;
            $resolvedExpiry = $expiryDate;

            foreach ($rows as $row) {
                $strikePrice = (float) ($row['strike_price'] ?? 0);
                $resolvedExpiry = (string) ($row['expiry'] ?? $resolvedExpiry);
                $spotPrice = (float) ($row['underlying_spot_price'] ?? $spotPrice);
                $pcr = isset($row['pcr']) ? (float) $row['pcr'] : null;

                foreach (['call_options' => 'CE', 'put_options' => 'PE'] as $legKey => $optionType) {
                    if (empty($row[$legKey]) || !is_array($row[$legKey])) {
                        continue;
                    }

                    $leg = $row[$legKey];
                    $md = $leg['market_data'] ?? [];
                    $greeks = $leg['option_greeks'] ?? [];

                    $ltp = (float) ($md['ltp'] ?? 0);
                    $prevClose = (float) ($md['close_price'] ?? 0);
                    $change = $prevClose > 0 ? ($ltp - $prevClose) : 0;
                    $changePercent = $prevClose > 0 ? ($change / $prevClose) * 100 : 0;

                    $processed[] = [
                        'symbol' => strtoupper($symbol),
                        'instrument_key' => $leg['instrument_key'] ?? null,
                        'expiry' => $resolvedExpiry,
                        'strike_price' => $strikePrice,
                        'option_type' => $optionType,
                        'ltp' => round($ltp, 2),
                        'bid' => round((float) ($md['bid_price'] ?? 0), 2),
                        'ask' => round((float) ($md['ask_price'] ?? 0), 2),
                        'volume' => (int) ($md['volume'] ?? 0),
                        'oi' => (int) ($md['oi'] ?? 0),
                        'prev_oi' => (int) ($md['prev_oi'] ?? 0),
                        'prev_close' => round($prevClose, 2),
                        'change' => round($change, 2),
                        'change_percent' => round($changePercent, 2),
                        'iv' => isset($greeks['iv']) ? round((float) $greeks['iv'], 2) : null,
                        'delta' => isset($greeks['delta']) ? (float) $greeks['delta'] : null,
                        'gamma' => isset($greeks['gamma']) ? (float) $greeks['gamma'] : null,
                        'theta' => isset($greeks['theta']) ? (float) $greeks['theta'] : null,
                        'vega' => isset($greeks['vega']) ? (float) $greeks['vega'] : null,
                        'pcr' => $pcr,
                        'underlying_spot_price' => $spotPrice,
                    ];
                }
            }

            return [
                'success' => !empty($processed),
                'data' => $processed,
                'expiry' => $resolvedExpiry,
                'underlying_spot_price' => $spotPrice,
                'source' => 'Live Market Feed',
                'is_real_data' => true,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Throwable $e) {
            Log::error('UpstoxAnalyticsService: getOptionChain exception', [
                'symbol' => $symbol,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Converts keywords (current_week, next_week, far_week, current_month, next_month, far_month)
     * into a concrete YYYY-MM-DD expiry using the contract list. Returns null if none found.
     */
    private function resolveExpiryKeyword(string $instrumentKey, string $expiry): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry)) {
            return $expiry;
        }

        $keywords = ['current_week', 'next_week', 'far_week', 'current_month', 'next_month', 'far_month'];
        if (!in_array($expiry, $keywords, true)) {
            return null;
        }

        $contracts = $this->getOptionContracts($instrumentKey);
        $expiries = $contracts['expiries'] ?? [];
        if (empty($expiries)) {
            return null;
        }

        $today = now('Asia/Kolkata')->format('Y-m-d');
        $upcoming = array_values(array_filter($expiries, fn ($d) => $d >= $today));
        if (empty($upcoming)) {
            return null;
        }

        if (str_ends_with($expiry, '_week')) {
            $index = match ($expiry) {
                'current_week' => 0,
                'next_week' => 1,
                default => 2, // far_week
            };
            return $upcoming[min($index, count($upcoming) - 1)];
        }

        // Monthly: group upcoming expiries by month, take the last expiry of the month
        $months = [];
        foreach ($upcoming as $d) {
            $months[substr($d, 0, 7)][] = $d;
        }
        $monthKeys = array_keys($months);
        $index = match ($expiry) {
            'current_month' => 0,
            'next_month' => 1,
            default => 2, // far_month
        };
        $key = $monthKeys[min($index, count($monthKeys) - 1)];
        return end($months[$key]) ?: null;
    }

    /**
     * Option Contracts / Expiries V2: GET /v2/option/contract
     */
    public function getOptionContracts(string $symbol): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'UPSTOX_ANALYTICS_TOKEN is not configured', 'data' => []];
        }

        $instrumentKey = $this->resolveInstrumentKey($symbol);
        if (!$instrumentKey) {
            return ['success' => false, 'message' => "Unsupported symbol: {$symbol}", 'data' => []];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(15)
                ->get("{$this->v2BaseUrl}/option/contract", [
                    'instrument_key' => $instrumentKey,
                ]);

            if (!$response->successful()) {
                return ['success' => false, 'message' => 'Upstox option contract HTTP error: ' . $response->status(), 'data' => []];
            }

            $contracts = $response->json()['data'] ?? [];
            $expiries = array_values(array_unique(array_filter(array_column($contracts, 'expiry'))));
            sort($expiries);

            return [
                'success' => true,
                'expiries' => $expiries,
                'count' => count($contracts),
                'data' => $contracts,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Intraday Candle Data V3: GET /v3/historical-candle/intraday/{instrument_key}/{unit}/{interval}
     * unit: minutes (1..300), hours (1..5), days (1)
     */
    public function getIntradayCandles(string $symbol, string $unit = 'minutes', int $interval = 5): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'UPSTOX_ANALYTICS_TOKEN is not configured', 'data' => []];
        }

        $instrumentKey = $this->resolveInstrumentKey($symbol);
        if (!$instrumentKey) {
            return ['success' => false, 'message' => "Unsupported symbol: {$symbol}", 'data' => []];
        }

        $encodedKey = rawurlencode($instrumentKey);
        $url = "{$this->v3BaseUrl}/historical-candle/intraday/{$encodedKey}/{$unit}/{$interval}";

        try {
            $response = Http::withHeaders($this->headers())->timeout(15)->get($url);

            if (!$response->successful()) {
                Log::warning('UpstoxAnalyticsService: Intraday Candles V3 failed', [
                    'symbol' => $symbol,
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return ['success' => false, 'message' => 'Upstox intraday candle HTTP error: ' . $response->status(), 'data' => []];
            }

            $rawCandles = $response->json()['data']['candles'] ?? [];
            return [
                'success' => true,
                'symbol' => strtoupper($symbol),
                'instrument_key' => $instrumentKey,
                'unit' => $unit,
                'interval' => $interval,
                'data' => $this->normalizeCandles($rawCandles),
                'source' => 'Live Market Feed',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Historical Candle Data V3: GET /v3/historical-candle/{instrument_key}/{unit}/{interval}/{to_date}/{from_date}
     * unit: minutes, hours, days, weeks, months
     */
    public function getHistoricalCandles(
        string $symbol,
        string $unit = 'days',
        int $interval = 1,
        ?string $toDate = null,
        ?string $fromDate = null
    ): array {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'UPSTOX_ANALYTICS_TOKEN is not configured', 'data' => []];
        }

        $instrumentKey = $this->resolveInstrumentKey($symbol);
        if (!$instrumentKey) {
            return ['success' => false, 'message' => "Unsupported symbol: {$symbol}", 'data' => []];
        }

        $to = $toDate ?: now('Asia/Kolkata')->format('Y-m-d');
        $from = $fromDate ?: now('Asia/Kolkata')->subDays(30)->format('Y-m-d');
        $encodedKey = rawurlencode($instrumentKey);
        $url = "{$this->v3BaseUrl}/historical-candle/{$encodedKey}/{$unit}/{$interval}/{$to}/{$from}";

        try {
            $response = Http::withHeaders($this->headers())->timeout(15)->get($url);

            if (!$response->successful()) {
                Log::warning('UpstoxAnalyticsService: Historical Candles V3 failed', [
                    'symbol' => $symbol,
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500),
                ]);

                return ['success' => false, 'message' => 'Upstox historical candle HTTP error: ' . $response->status(), 'data' => []];
            }

            $rawCandles = $response->json()['data']['candles'] ?? [];
            return [
                'success' => true,
                'symbol' => strtoupper($symbol),
                'instrument_key' => $instrumentKey,
                'unit' => $unit,
                'interval' => $interval,
                'from_date' => $from,
                'to_date' => $to,
                'data' => $this->normalizeCandles($rawCandles),
                'source' => 'Live Market Feed',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Unified chart candles helper with Redis caching and intraday -> historical fallback
     * so charts always display real candles even after market close or on weekends.
     * Supported timeframes: 1m, 5m, 15m, 30m, 1h, 1D, 1W
     */
    public function getCandlesForChart(string $symbol, string $timeframe = '5m'): array
    {
        $tf = trim($timeframe);
        $cacheKey = 'upstox_chart_candles_' . md5(strtoupper($symbol) . '_' . $tf);
        $isMarketOpen = (app(\App\Services\MarketStatusService::class)->getMarketStatus()['status'] ?? 'CLOSED') === 'OPEN';
        $ttl = $isMarketOpen ? 30 : 600;

        return Cache::remember($cacheKey, $ttl, function () use ($symbol, $tf) {
            $now = now('Asia/Kolkata');

            if ($tf === '1D') {
                return $this->getHistoricalCandles($symbol, 'days', 1, $now->format('Y-m-d'), $now->copy()->subDays(90)->format('Y-m-d'));
            }
            if ($tf === '1W') {
                return $this->getHistoricalCandles($symbol, 'weeks', 1, $now->format('Y-m-d'), $now->copy()->subDays(365)->format('Y-m-d'));
            }

            [$unit, $interval] = match ($tf) {
                '1m' => ['minutes', 1],
                '15m' => ['minutes', 15],
                '30m' => ['minutes', 30],
                '1h' => ['hours', 1],
                default => ['minutes', 5],
            };

            $intraday = $this->getIntradayCandles($symbol, $unit, $interval);
            if (!empty($intraday['success']) && !empty($intraday['data'])) {
                return $intraday;
            }

            // Fallback to recent historical candles (last 7 days) when intraday is empty
            return $this->getHistoricalCandles(
                $symbol,
                $unit,
                $interval,
                $now->format('Y-m-d'),
                $now->copy()->subDays(7)->format('Y-m-d')
            );
        });
    }

    /**
     * Quick health check to verify Analytics Token with NIFTY 50 quote + option chain.
     */
    public function healthCheck(): array
    {
        if (!$this->isConfigured()) {
            return [
                'configured' => false,
                'message' => 'Set UPSTOX_ANALYTICS_TOKEN in .env to enable Upstox Analytics API',
            ];
        }

        $quote = $this->getFullMarketQuotes(['NIFTY 50']);
        $chain = $this->getOptionChain('NIFTY 50', 'current_week');

        return [
            'configured' => true,
            'quotes_ok' => (bool) ($quote['success'] ?? false),
            'nifty_ltp' => $quote['data']['NIFTY 50']['ltp'] ?? null,
            'option_chain_ok' => (bool) ($chain['success'] ?? false),
            'option_chain_count' => count($chain['data'] ?? []),
            'expiry' => $chain['expiry'] ?? null,
        ];
    }

    private function normalizeCandles(array $rawCandles): array
    {
        $candles = [];
        foreach ($rawCandles as $c) {
            if (!is_array($c) || count($c) < 5) {
                continue;
            }
            $candles[] = [
                'timestamp' => $c[0],
                'open' => (float) $c[1],
                'high' => (float) $c[2],
                'low' => (float) $c[3],
                'close' => (float) $c[4],
                'volume' => (int) ($c[5] ?? 0),
                'oi' => (int) ($c[6] ?? 0),
            ];
        }

        // Upstox returns newest-first; reverse so charts get chronological order
        return array_reverse($candles);
    }
}
