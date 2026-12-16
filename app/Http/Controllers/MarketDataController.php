<?php

namespace App\Http\Controllers;

use App\Services\MarketStatusService;
use App\Services\OptionsService;
use App\Services\FreeMarketDataService;
use App\Models\MarketData;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class MarketDataController extends Controller
{
    private $marketStatusService;
    private $optionsService;
    private $freeMarketDataService;

    public function __construct(MarketStatusService $marketStatusService, OptionsService $optionsService, FreeMarketDataService $freeMarketDataService)
    {
        $this->marketStatusService = $marketStatusService;
        $this->optionsService = $optionsService;
        $this->freeMarketDataService = $freeMarketDataService;
    }

    /**
     * Get underlying price from the latest market snapshot (Redis -> MySQL)
     */
    private function getUnderlyingFromMarketData(string $symbol): ?float
    {
        try {
            $data = \App\Models\MarketData::getLatestSnapshot();
            if (empty($data)) { return null; }

            // Map symbol names used by options to snapshot keys
            $map = [
                'NIFTY' => 'NIFTY 50',
                'NIFTY 50' => 'NIFTY 50',
                'BANKNIFTY' => 'NIFTY BANK',
                'NIFTY BANK' => 'NIFTY BANK',
            ];
            $key = $map[$symbol] ?? $symbol;
            if (isset($data[$key]['ltp'])) {
                return (float)$data[$key]['ltp'];
            }
            return null;
        } catch (\Exception $e) {
            \Log::warning('Failed reading latest market snapshot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Price history for one symbol (from market_data_history table)
     * GET /api/market-data/history/{symbol}?from=YYYY-MM-DD HH:MM:SS&to=...&limit=500
     */
    public function getSymbolHistory(Request $request, string $symbol): JsonResponse
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:5000',
        ]);

        $from = $request->filled('from') ? \Carbon\Carbon::parse($request->input('from'), 'Asia/Kolkata') : null;
        $to = $request->filled('to') ? \Carbon\Carbon::parse($request->input('to'), 'Asia/Kolkata') : null;
        $rows = \App\Models\MarketData::getHistory(
            strtoupper(trim($symbol)),
            $from,
            $to,
            (int) $request->input('limit', 500)
        );

        return response()->json([
            'success' => true,
            'symbol' => strtoupper(trim($symbol)),
            'count' => $rows->count(),
            'data' => $rows->map(fn ($r) => [
                'ltp' => (float) $r->ltp,
                'change' => (float) $r->change,
                'change_percent' => (float) $r->change_percent,
                'high' => (float) $r->high,
                'low' => (float) $r->low,
                'open' => (float) $r->open,
                'prev_close' => (float) $r->prev_close,
                'volume' => (float) $r->volume,
                'data_timestamp' => $r->data_timestamp?->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s'),
                'fetched_at' => $r->fetched_at?->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s'),
                'market_status' => $r->market_status,
                'data_source' => $r->data_source,
            ]),
        ]);
    }

    /**
     * Get market status (Open/Closed with trading hours)
     */
    public function getMarketStatus(): JsonResponse
    {
        try {
            // Simple market hours check for Indian stock market (NSE/BSE)
            $currentTime = now('Asia/Kolkata');
            $currentHour = (int) $currentTime->format('H');
            $currentMinute = (int) $currentTime->format('i');
            $currentDay = $currentTime->format('N'); // 1 (Monday) to 7 (Sunday)
            
            // Market hours: Monday to Friday, 9:00 AM to 3:45 PM IST
            $isWeekday = $currentDay >= 1 && $currentDay <= 5; // Monday to Friday
            $isMarketHours = false;
            
            if ($isWeekday) {
                $currentTimeMinutes = ($currentHour * 60) + $currentMinute;
                $marketOpenMinutes = (9 * 60) + 0; // 9:00 AM (pre-market counts as live)
                $marketCloseMinutes = (15 * 60) + 45; // 3:45 PM
                
                $isMarketHours = $currentTimeMinutes >= $marketOpenMinutes && $currentTimeMinutes <= $marketCloseMinutes;
            }
            
            $marketStatus = [
                'is_open' => $isMarketHours,
                'current_time' => $currentTime->format('H:i:s'),
                'current_date' => $currentTime->format('Y-m-d'),
                'market_status' => $isMarketHours ? 'OPEN' : 'CLOSED',
                'next_open_time' => $isMarketHours ? null : $this->getNextMarketOpenTime($currentTime),
                'timezone' => 'Asia/Kolkata'
            ];
            
            return response()->json([
                'success' => true,
                'data' => $marketStatus,
                'message' => 'Market status retrieved successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting market status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get market status',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    private function getNextMarketOpenTime($currentTime)
    {
        $nextOpen = $currentTime->copy();
        
        // If it's weekend, move to Monday
        if ($nextOpen->format('N') > 5) {
            $nextOpen->next('Monday');
        }
        // If it's after market hours on weekday, move to next day
        elseif ($nextOpen->format('H') >= 16 || ($nextOpen->format('H') == 15 && $nextOpen->format('i') > 45)) {
            $nextOpen->addDay();
            // Skip weekend
            if ($nextOpen->format('N') > 5) {
                $nextOpen->next('Monday');
            }
        }
        
        $nextOpen->setTime(9, 0, 0); // Set to 9:00 AM
        return $nextOpen->format('Y-m-d H:i:s');
    }

    /**
     * Get market dashboard data
     */
    public function getDashboardData(): JsonResponse
    {
        try {
            // Get market status
            $marketStatus = $this->marketStatusService->getMarketStatus();
            $isMarketLive = $this->marketStatusService->isMarketLive();
            
            // First, try to get data from database (faster and more reliable)
            $allMarketData = MarketData::getAllMarketData(true);
            $lastUpdate = MarketData::getLatestDataTimestamp() ?? now();
            $dataType = $isMarketLive ? 'LIVE' : 'HISTORICAL';
            
            // Filter to show only major indices (NIFTY 50, NIFTY BANK, SENSEX)
            $marketData = $this->filterToMajorIndices($allMarketData);
            
            // Check if database data is fresh (within last 5 minutes)
            $isDataFresh = MarketData::isDataFresh();
            
            if (empty($marketData) || !$isDataFresh) {
                Log::info("Database data is stale or empty, fetching fresh data from APIs");
                
                // Try to get fresh data from free APIs
                $freeDataResult = $this->freeMarketDataService->getLiveMarketData();
                
                if ($freeDataResult['success'] && !empty($freeDataResult['data'])) {
                    // Use fresh API data (it's already filtered by the service)
                    $marketData = $freeDataResult['data'];
                    $dataSourceMessage = $freeDataResult['source'] ?? 'Free API Market Data';
                    $lastUpdate = now();
                    
                    Log::info("Using fresh API data for dashboard: {$freeDataResult['source']}");
                } else {
                    // Fallback to existing database data
                    $dataSourceMessage = 'Database Data (Stale)';
                    Log::info("Using existing database data for dashboard");
                }
            } else {
                // Use fresh database data
                $dataSourceMessage = 'Database Data (Fresh)';
                Log::info("Using fresh database data for dashboard");
            }
            
            // Convert data to array format for frontend
            $liveStocks = [];
            foreach ($marketData as $symbol => $stockData) {
                $liveStocks[] = [
                    'symbol' => $symbol,
                    'ltp' => $stockData['ltp'] ?? 0,
                    'change' => $stockData['change'] ?? 0,
                    'change_percent' => $stockData['change_percent'] ?? 0,
                    'high' => $stockData['high'] ?? 0,
                    'low' => $stockData['low'] ?? 0,
                    'open' => $stockData['open'] ?? 0,
                    'prev_close' => $stockData['prev_close'] ?? 0,
                    'volume' => $stockData['volume'] ?? 0,
                    'timestamp' => $stockData['timestamp'] ?? $lastUpdate->toISOString(),
                    'is_live' => $stockData['is_live'] ?? false,
                    'market_status' => $stockData['market_status'] ?? 'UNKNOWN'
                ];
            }
            
            // Prepare response data
            $responseData = [
                'market_status' => $marketStatus,
                'is_market_live' => $isMarketLive,
                'data_type' => $dataType,
                'live_stocks' => $liveStocks,
                'quotes' => $liveStocks,
                'indices' => array_slice($liveStocks, 0, 5), // First 5 as indices
                'top_gainers' => array_slice($liveStocks, 0, 10), // First 10 as gainers
                'top_losers' => array_slice($liveStocks, 5, 10), // Next 10 as losers
                'timestamp' => $lastUpdate->toISOString(),
                'data_source' => $dataSourceMessage,
                'last_updated' => $lastUpdate->format('H:i:s'),
                'last_update' => $lastUpdate->toISOString()
            ];

            return response()->json([
                'success' => true,
                'data' => $responseData,
                'message' => 'Market data loaded successfully from database'
            ]);
        } catch (\Exception $e) {
            Log::error('Market Data Dashboard Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch market data'
            ], 500);
        }
    }


    /**
     * Get market quotes
     */
    public function getMarketQuotes(Request $request): JsonResponse
    {
        try {
            $symbols = $request->get('symbols', []);
            $result = $this->freeMarketDataService->getLiveMarketData($symbols);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'data' => $result['data'],
                    'message' => 'Market quotes fetched successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'],
                    'message' => 'Failed to fetch market quotes'
                ], 503);
            }

        } catch (\Exception $e) {
            Log::error('Market Data Quotes Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch market quotes'
            ], 500);
        }
    }



    /**
     * Get market indices
     */
    public function getMarketIndices(): JsonResponse
    {
        try {
            $result = $this->freeMarketDataService->getLiveMarketData();

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'data' => $result['data'],
                    'message' => 'Market indices fetched successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'],
                    'message' => 'Failed to fetch market indices'
                ], 503);
            }

        } catch (\Exception $e) {
            Log::error('Market Data Indices Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch market indices'
            ], 500);
        }
    }

    /**
     * Get top gainers
     */
    public function getTopGainers(): JsonResponse
    {
        try {
            // Get market data and sort by change percentage to find top gainers
            $result = $this->freeMarketDataService->getLiveMarketData();
            
            if ($result['success'] && !empty($result['data'])) {
                $stocks = $result['data'];
                // Sort by change_percent descending to get top gainers
                uasort($stocks, function($a, $b) {
                    return $b['change_percent'] <=> $a['change_percent'];
                });
                
                $topGainers = array_slice($stocks, 0, 10, true); // Get top 10
                
                return response()->json([
                    'success' => true,
                    'data' => $topGainers,
                    'message' => 'Top gainers loaded successfully from Free API'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No market data available'
                ], 404);
            }
        } catch (\Exception $e) {
            Log::error('Free API Top Gainers Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch top gainers'
            ], 500);
        }
    }

    /**
     * Get top losers
     */
    public function getTopLosers(): JsonResponse
    {
        try {
            // Get market data and sort by change percentage to find top losers
            $result = $this->freeMarketDataService->getLiveMarketData();
            
            if ($result['success'] && !empty($result['data'])) {
                $stocks = $result['data'];
                // Sort by change_percent ascending to get top losers
                uasort($stocks, function($a, $b) {
                    return $a['change_percent'] <=> $b['change_percent'];
                });
                
                $topLosers = array_slice($stocks, 0, 10, true); // Get top 10
                
                return response()->json([
                    'success' => true,
                    'data' => $topLosers,
                    'message' => 'Top losers loaded successfully from Free API'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No market data available'
                ], 404);
            }

        } catch (\Exception $e) {
            Log::error('Free API Top Losers Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch top losers'
            ], 500);
        }
    }

    /**
     * Search instruments (placeholder - would need search API)
     */
    public function searchInstruments(Request $request): JsonResponse
    {
        try {
            $query = $request->get('q', '');
            
            if (empty($query)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Search query is required',
                    'message' => 'Please provide a search query'
                ], 400);
            }

            // Placeholder - search API would be implemented here
            return response()->json([
                'success' => false,
                'error' => 'Search API not implemented',
                'message' => 'Search functionality not available yet'
            ], 501);

        } catch (\Exception $e) {
            Log::error('Search Instruments Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to search instruments'
            ], 500);
        }
    }

    /**
     * Get live stock data (using WebSocket service)
     */
    public function getLiveStockData(Request $request): JsonResponse
    {
        try {
            $symbols = $request->get('symbols', []);
            
            // Get live market data from free APIs
            $result = $this->freeMarketDataService->getLiveMarketData($symbols);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'data' => $result,
                    'message' => 'Live stock data fetched successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to fetch live data',
                    'message' => 'Real-time data unavailable'
                ], 503);
            }

        } catch (\Exception $e) {
            Log::error('Live Stock Data Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch live stock data'
            ], 500);
        }
    }

    /**
     * Get historical data (placeholder - would need historical API)
     */
    public function getHistoricalData(Request $request): JsonResponse
    {
        try {
            // Placeholder - historical API would be implemented here
            return response()->json([
                'success' => false,
                'error' => 'Historical data API not implemented',
                'message' => 'Historical data functionality not available yet'
            ], 501);

        } catch (\Exception $e) {
            Log::error('Historical Data Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch historical data'
            ], 500);
        }
    }

    /**
     * Latest market data for the admin stock page.
     *
     * Reads the stored snapshot (Redis first, MySQL fallback) and returns instantly.
     * External market APIs are NEVER called inline here - if the stored data is stale,
     * a background `market:refresh` process is started so this response is not delayed.
     */
    public function getLiveDataFromPython(): JsonResponse
    {
        try {
            $marketStatus = $this->marketStatusService->getMarketStatus();
            $isMarketLive = $this->marketStatusService->isMarketLive();

            $liveData = MarketData::getLatestSnapshot();

            // First ever run (nothing stored yet): fetch once, synchronously - only while market is open
            if (empty($liveData) && $isMarketLive) {
                \Illuminate\Support\Facades\Artisan::call('market:refresh');
                $liveData = MarketData::refreshLatestCache();
            }

            $newest = MarketData::getLatestDataTimestamp();
            $ageSeconds = $newest ? (int) $newest->diffInSeconds(now()) : null;

            // During market hours data older than 15s is stale; when closed, refresh less often
            // Also force a final post-close sync once after 3:40 PM IST so official NSE closing prices are stored
            $nowIst = now('Asia/Kolkata');
            $closingSyncAt = $nowIst->copy()->setTime(15, 40, 0);
            $needsClosingSync = !$isMarketLive
                && !$nowIst->isWeekend()
                && $nowIst->greaterThanOrEqualTo($closingSyncAt)
                && ($newest === null || $newest->copy()->setTimezone('Asia/Kolkata')->lessThan($closingSyncAt));

            // Market open: refresh if data older than 15s. Market closed: NO external refresh,
            // except the one-time post-close sync (needsClosingSync).
            $isStale = $isMarketLive
                ? ($ageSeconds === null || $ageSeconds > 15)
                : $needsClosingSync;

            // Non-blocking detached background refresh (lock prevents many parallel refreshes)
            if ($isStale && \Illuminate\Support\Facades\Cache::add('market_refresh_lock', 1, 25)) {
                $artisanArgs = $needsClosingSync && !$isMarketLive ? ' market:refresh --closing' : ' market:refresh';
                $cmd = 'nohup ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(base_path('artisan')) . $artisanArgs . ' >/dev/null 2>&1 &';
                exec($cmd);
                Log::info('Market data is stale - detached background refresh started');
            }

            $dataSource = $this->marketStatusService->getDataSourceMessage();
            $items = collect($liveData)->map(function ($item) use ($marketStatus, $isMarketLive, $dataSource) {
                $item['market_status'] = $marketStatus['status'];
                $item['is_live'] = $isMarketLive;
                $item['data_source'] = $item['data_source'] ?? $dataSource;
                return $item;
            })->all();

            return response()->json([
                'success' => true,
                'data' => $items,
                'last_update' => $newest?->toISOString(),
                'data_count' => count($items),
                'data_type' => $isMarketLive ? 'LIVE' : 'HISTORICAL',
                'is_market_live' => $isMarketLive,
                'is_stale' => $isStale,
                'data_age_seconds' => $ageSeconds,
                'market_status' => $marketStatus,
                'price_label' => $isMarketLive ? 'Live' : 'Closing price • 3:30 PM',
                'data_source' => $dataSource,
                'message' => $isStale
                    ? 'Showing last stored data; refreshing in background'
                    : 'Live data from database',
            ]);
        } catch (\Exception $e) {
            Log::error('Live Data Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch live data'
            ], 500);
        }
    }

    /**
     * Get live data directly from Python script (minimal caching for performance)
     */
    private function getLiveDataFromPythonScript(): array
    {
        try {
            // Check if we have very recent data (last 2 seconds)
            $cachedData = Cache::get('free_market_data', []);
            $lastUpdate = Cache::get('free_market_last_update', null);
            
            // If data is very recent (less than 30 seconds old), use it
            if (!empty($cachedData) && $lastUpdate && $lastUpdate->diffInSeconds(now()) < 30) {
                Log::info('Using very recent cached data - ' . count($cachedData) . ' symbols');
                return $cachedData;
            }
            
            // Otherwise, trigger fresh data fetch
            \App\Jobs\FetchFreeMarketDataJob::dispatch();
            
            // Wait briefly for job to complete
            usleep(500000); // 0.5 seconds
            
            // Try to get fresh data
            $freshData = Cache::get('free_market_data', []);
            if (!empty($freshData)) {
                Log::info('Fresh data fetched - ' . count($freshData) . ' symbols');
                return $freshData;
            }
            
            Log::warning('No live data available');
            return [];
            
        } catch (\Exception $e) {
            Log::error('Error getting live data: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Trigger manual data fetch
     */
    public function triggerDataFetch(): JsonResponse
    {
        try {
            $actor = auth('api')->user() ?: auth()->user();
            if (!$actor || !(bool) ($actor->is_admin ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            \App\Jobs\FetchFreeMarketDataJob::dispatch();
            
            return response()->json([
                'success' => true,
                'message' => 'Data fetch job dispatched successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Trigger Data Fetch Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to trigger data fetch'
            ], 500);
        }
    }

    /**
     * Subscribe to specific symbols
     */
    public function subscribeToSymbols(Request $request): JsonResponse
    {
        try {
            $symbols = $request->get('symbols', []);
            
            if (empty($symbols)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Symbols array is required',
                    'message' => 'Please provide symbols to subscribe'
                ], 400);
            }

            // For free APIs, we don't need to subscribe - just return success
            $result = ['success' => true, 'message' => 'Free APIs automatically provide all available symbols'];

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'data' => $result,
                    'message' => 'Successfully subscribed to symbols'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to subscribe to symbols',
                    'message' => 'Symbol subscription failed'
                ], 503);
            }

        } catch (\Exception $e) {
            Log::error('Subscribe Symbols Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to subscribe to symbols'
            ], 500);
        }
    }

    /**
     * Get all symbols that have options trading available
     */
    public function getValidOptionSymbols(): JsonResponse
    {
        try {
            $symbols = \Illuminate\Support\Facades\Cache::remember('valid_option_symbols_list', 300, function () {
                $local = \App\Models\MarketData::query()
                    ->whereNotNull('symbol')
                    ->orderBy('symbol')
                    ->pluck('symbol')
                    ->unique()
                    ->values()
                    ->all();

                if (!empty($local)) {
                    return $local;
                }

                return ['NIFTY 50', 'NIFTY BANK', 'RELIANCE', 'TCS', 'HDFCBANK', 'INFY', 'ICICIBANK', 'SBIN', 'ITC', 'BHARTIARTL'];
            });

            return response()->json([
                'success' => true,
                'data' => $symbols,
                'count' => count($symbols),
                'source' => 'local_market_data',
                'message' => 'Valid option symbols fetched successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('MarketDataController: Exception in getValidOptionSymbols - ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Server error',
                'message' => 'Failed to fetch valid option symbols'
            ], 500);
        }
    }

    /**
     * Get available expiry dates for a symbol
     */
    public function getOptionExpiries($symbol): JsonResponse
    {
        try {
            Log::info("MarketDataController: Getting expiry dates for symbol: {$symbol}");

            // Prefer Upstox contract list (reliable live expiries)
            $upstox = app(\App\Services\UpstoxAnalyticsService::class);
            if ($upstox->isConfigured()) {
                $contracts = $upstox->getOptionContracts($symbol);
                $raw = $contracts['expiries'] ?? [];
                if (!empty($contracts['success']) && !empty($raw)) {
                    $today = now('Asia/Kolkata')->startOfDay();
                    $formatted = [];
                    foreach ($raw as $expiry) {
                        try {
                            $date = \Carbon\Carbon::parse($expiry)->timezone('Asia/Kolkata')->startOfDay();
                        } catch (\Throwable $e) {
                            continue;
                        }
                        if ($date->lt($today)) {
                            continue;
                        }
                        $formatted[] = [
                            'value' => $date->format('Y-m-d'),
                            'label' => $date->format('d M Y'),
                            'short' => $date->format('d M'),
                            'date' => $date->format('Y-m-d'),
                            'timestamp' => $date->timestamp,
                        ];
                    }
                    if (!empty($formatted)) {
                        return response()->json([
                            'success' => true,
                            'data' => $formatted,
                            'symbol' => $symbol,
                            'source' => 'upstox',
                            'message' => 'Available expiry dates fetched successfully',
                        ]);
                    }
                }
            }

            $result = $this->optionsService->getAvailableExpiries($symbol);

            if ($result['success']) {
                $data = array_map(function ($row) {
                    $value = (string) ($row['value'] ?? '');
                    // Normalize Ymd -> Y-m-d for Upstox/frontend consistency
                    if (preg_match('/^\d{8}$/', $value)) {
                        $value = substr($value, 0, 4) . '-' . substr($value, 4, 2) . '-' . substr($value, 6, 2);
                    }
                    $label = $row['label'] ?? $value;
                    $short = $row['short'] ?? null;
                    if (!$short) {
                        try {
                            $short = \Carbon\Carbon::parse($value)->format('d M');
                        } catch (\Throwable $e) {
                            $short = $label;
                        }
                    }
                    return array_merge($row, [
                        'value' => $value,
                        'label' => $label,
                        'short' => $short,
                    ]);
                }, $result['data'] ?? []);

                return response()->json([
                    'success' => true,
                    'data' => $data,
                    'symbol' => $result['symbol'] ?? $symbol,
                    'message' => $result['message'],
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'No expiries',
                'message' => $result['message'] ?? 'No expiry data available',
                'data' => [],
            ], 200);
        } catch (\Exception $e) {
            Log::error('MarketDataController: Exception in getOptionExpiries - ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Server error',
                'message' => 'Failed to fetch expiry dates',
                'data' => [],
            ], 500);
        }
    }

    /**
     * Get Option Chain for a specific symbol
     */
    public function getOptionChain($symbol): JsonResponse
    {
        try {
            // Get expiry from query parameter (YYYY-MM-DD or Ymd); null = nearest/current week
            $expiryRaw = request()->query('expiry');
            $expiry = $this->normalizeExpiryDate(is_string($expiryRaw) ? $expiryRaw : null);
            
            // Get market status
            $marketStatus = $this->marketStatusService->getMarketStatus();
            $isMarketOpen = ($marketStatus['status'] ?? 'CLOSED') === 'OPEN';
            
            // Try free market data service for option chain first
            $freeResp = $this->freeMarketDataService->getOptionChain($symbol, $expiry);
            if ($freeResp['success'] && !empty($freeResp['data'])) {
                $isCached = $freeResp['is_cached'] ?? false;
                // Always trust MarketStatusService for open/closed UI — freeResp often
                // omits market_status or leaves a stale CLOSED from cache.
                $marketStatusFromResponse = $isMarketOpen ? 'OPEN' : 'CLOSED';
                
                Log::info("Using free market data service for option chain" . ($isCached ? " (cached)" : "") . " - Market: {$marketStatusFromResponse}");
                
                // Determine message based on market status
                $message = $freeResp['message'] ?? '';
                if (empty($message)) {
                    if (!$isMarketOpen) {
                        $message = 'Market is closed - showing last available prices';
                    } elseif ($isCached) {
                        $message = 'Showing last available market data';
                    } else {
                        $message = 'Real option prices from free API';
                    }
                }
                
                $resolvedExpiry = $freeResp['expiry']
                    ?? ($freeResp['data'][0]['expiry'] ?? null)
                    ?? $expiry;

                // Prefer live spot from chain/API/market_data — never hardcode 25000
                $underlyingPrice = (float) ($freeResp['underlying_price']
                    ?? ($freeResp['data'][0]['underlying_spot_price'] ?? 0)
                    ?? 0);
                if ($underlyingPrice <= 0) {
                    $underlyingPrice = (float) ($this->getUnderlyingFromMarketData(strtoupper((string) $symbol)) ?? 0);
                }

                return response()->json([
                    'success' => true,
                    'data' => $freeResp['data'],
                    'symbol' => $symbol,
                    'expiry' => $resolvedExpiry,
                    'underlying_price' => $underlyingPrice > 0 ? $underlyingPrice : null,
                    'data_source' => $freeResp['source'] ?? 'Free API (1-2 min delayed)',
                    'message' => $message,
                    'total_options' => count($freeResp['data']),
                    'is_cached' => $isCached,
                    'market_status' => $marketStatusFromResponse,
                    'is_market_open' => $isMarketOpen,
                    'timestamp' => $freeResp['timestamp'] ?? now()->toISOString()
                ]);
            }

            // Return error with helpful message
            $errorMessage = $freeResp['message'] ?? 'No option chain data available from free APIs. The market may be closed or NSE API is temporarily unavailable.';
            Log::warning("Free APIs failed for {$symbol}: " . $errorMessage);
            return response()->json([
                'success' => false,
                'message' => $errorMessage,
                'data' => [],
                'market_status' => $isMarketOpen ? 'OPEN' : 'CLOSED',
                'is_market_open' => $isMarketOpen
            ], 200); // Return 200 to avoid frontend errors
        } catch (\Exception $e) {
            Log::error('Options Chain Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch option chain'
            ], 500);
        }
    }

    /**
     * Get Options Dashboard Data
     */
    public function getOptionsDashboard(): JsonResponse
    {
        try {
            $result = $this->optionsService->getOptionsDashboard();
            
            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('Options Dashboard Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch options dashboard'
            ], 500);
        }
    }

    /**
     * Batch option premiums from local option_chains (for WS live P&L — no external HTTP).
     * Accepts ?contracts=NIFTY:25800:CE,BANKNIFTY:59000:CE or JSON body { contracts: [...] }.
     */
    public function getOptionPremiumsBatch(Request $request): JsonResponse
    {
        try {
            $contracts = $request->input('contracts');
            if (is_string($contracts) && $contracts !== '') {
                $contracts = array_values(array_filter(array_map('trim', explode(',', $contracts))));
            }
            if (!is_array($contracts) || empty($contracts)) {
                $raw = (string) $request->query('contracts', '');
                $contracts = $raw !== '' ? array_values(array_filter(array_map('trim', explode(',', $raw)))) : [];
            }

            $parsed = [];
            foreach (array_slice($contracts, 0, 100) as $c) {
                if (is_array($c)) {
                    $symbol = strtoupper(trim((string) ($c['symbol'] ?? '')));
                    $strike = (float) ($c['strike_price'] ?? $c['strike'] ?? 0);
                    $type = strtoupper(trim((string) ($c['option_type'] ?? $c['type'] ?? '')));
                } else {
                    $parts = explode(':', (string) $c);
                    if (count($parts) < 3) {
                        continue;
                    }
                    $symbol = strtoupper(trim($parts[0]));
                    $strike = (float) $parts[1];
                    $type = strtoupper(trim($parts[2]));
                }
                if ($symbol === '' || $strike <= 0 || $type === '') {
                    continue;
                }
                if (in_array($type, ['CALL', 'C'], true)) {
                    $type = 'CE';
                } elseif (in_array($type, ['PUT', 'P'], true)) {
                    $type = 'PE';
                }
                if (!in_array($type, ['CE', 'PE'], true)) {
                    continue;
                }
                $map = [
                    'NIFTY 50' => 'NIFTY',
                    'NIFTY50' => 'NIFTY',
                    'NIFTY BANK' => 'BANKNIFTY',
                    'BANK NIFTY' => 'BANKNIFTY',
                ];
                $symbol = $map[$symbol] ?? $symbol;
                $parsed[] = compact('symbol', 'strike', 'type');
            }

            if (empty($parsed)) {
                return response()->json(['success' => true, 'data' => [], 'count' => 0]);
            }

            $out = [];
            foreach ($parsed as $p) {
                $row = \Illuminate\Support\Facades\DB::table('option_chains')
                    ->where('symbol', $p['symbol'])
                    ->where('option_type', $p['type'])
                    ->whereRaw('ABS(strike_price - ?) < 0.01', [$p['strike']])
                    ->orderByDesc('expiry_date')
                    ->orderByDesc('data_timestamp')
                    ->first(['ltp', 'bid', 'ask', 'expiry_date']);

                $ltp = 0.0;
                if ($row) {
                    $ltp = (float) ($row->ltp ?? 0);
                    if ($ltp <= 0) {
                        $bid = (float) ($row->bid ?? 0);
                        $ask = (float) ($row->ask ?? 0);
                        if ($bid > 0 && $ask > 0) {
                            $ltp = round(($bid + $ask) / 2, 2);
                        } else {
                            $ltp = $bid > 0 ? $bid : $ask;
                        }
                    }
                }

                $key = $p['symbol'] . ':' . (string) (0 + $p['strike']) . ':' . $p['type'];
                $out[$key] = [
                    'symbol' => $p['symbol'],
                    'strike_price' => $p['strike'],
                    'option_type' => $p['type'],
                    'ltp' => $ltp > 0 ? $ltp : null,
                    'expiry' => $row->expiry_date ?? null,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $out,
                'count' => count($out),
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            Log::error('getOptionPremiumsBatch: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch option premiums',
            ], 500);
        }
    }

    /**
     * Get current option price for a specific strike and option type
     */
    public function getCurrentOptionPrice(): JsonResponse
    {
        try {
            $symbol = request()->query('symbol');
            $strikePrice = request()->query('strike_price');
            $optionType = request()->query('option_type');
            
            if (!$symbol || !$strikePrice || !$optionType) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required parameters: symbol, strike_price, option_type'
                ], 400);
            }
            
            // Use live underlying price from frontend, fallback to defaults
            $underlyingPrice = request()->query('underlying_price');
            if (!$underlyingPrice || $underlyingPrice <= 0) {
                if ($symbol === 'NIFTY') {
                    $underlyingPrice = 25000;
                } elseif ($symbol === 'BANKNIFTY') {
                    $underlyingPrice = 52000;
                } else {
                    $underlyingPrice = 25000;
                }
            }
            
            $targetStrike = (float) $strikePrice;
            $targetType = strtoupper($optionType) === 'CALL' ? 'CALL' : 'PUT';
            
            // Try free market data service first for real option prices
            $freeResp = $this->freeMarketDataService->getOptionChain($symbol);
            if ($freeResp['success'] && !empty($freeResp['data'])) {
                foreach ($freeResp['data'] as $option) {
                    if ((float)$option['strike_price'] == $targetStrike && 
                        strtoupper($option['option_type']) === $targetType) {
                        $price = (float)($option['ltp'] ?? 0);
                        if ($price > 0) {
                            return response()->json([
                                'success' => true,
                                'data' => [
                                    'symbol' => $symbol,
                                    'strike_price' => $targetStrike,
                                    'option_type' => strtoupper($optionType),
                                    'current_price' => $price,
                                    'underlying_price' => $underlyingPrice,
                                    'timestamp' => now()->toISOString(),
                                    'data_source' => $freeResp['source'] ?? 'Free API (1-2 min delayed)'
                                ]
                            ]);
                        }
                    }
                }
            }
            
            return response()->json([
                'success' => false,
                'message' => 'No option price available from free APIs'
            ], 404);
            
        } catch (\Exception $e) {
            Log::error('Get Current Option Price Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch current option price'
            ], 500);
        }
    }

    /**
     * Get Popular Options
     */
    public function getPopularOptions(): JsonResponse
    {
        try {
            $popularOptions = $this->optionsService->getPopularOptions();
            
            return response()->json([
                'success' => true,
                'data' => $popularOptions,
                'message' => 'Popular options retrieved successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Popular Options Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to fetch popular options'
            ], 500);
        }
    }

    /**
     * Search for a specific stock and return its data
     */
    public function searchStock(Request $request): JsonResponse
    {
        try {
            $symbol = $request->input('symbol');
            
            if (!$symbol) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock symbol is required'
                ], 400);
            }

            // Try to get data from database first
            $marketData = MarketData::getMarketDataForSymbols([$symbol], true);
            
            // Check if symbol exists in database
            if (isset($marketData[$symbol])) {
                return response()->json([
                    'success' => true,
                    'data' => $marketData[$symbol],
                    'message' => 'Stock data retrieved from database'
                ]);
            }

            // If not in database, return error for now (can be enhanced later)
            return response()->json([
                'success' => false,
                'message' => 'Stock not found in current data. Please try again when market is open.'
            ], 404);

        } catch (\Exception $e) {
            Log::error('Error in searchStock: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to search for stock',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update market data in database (manual trigger)
     */
    public function updateMarketData(): JsonResponse
    {
        try {
            Log::info("Manual market data update triggered");
            
            // Fetch fresh data from APIs
            $freeDataResult = $this->freeMarketDataService->getLiveMarketData();
            
            if ($freeDataResult['success'] && !empty($freeDataResult['data'])) {
                $count = count($freeDataResult['data']);
                
                return response()->json([
                    'success' => true,
                    'message' => "Market data updated successfully. {$count} symbols updated.",
                    'data_count' => $count,
                    'source' => $freeDataResult['source'] ?? 'Free API',
                    'timestamp' => now()->toISOString()
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to fetch fresh market data from APIs',
                    'error' => $freeDataResult['message'] ?? 'Unknown error'
                ], 503);
            }
            
        } catch (\Exception $e) {
            Log::error('Update Market Data Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to update market data'
            ], 500);
        }
    }

    /**
     * Get market data statistics
     */
    public function getMarketDataStats(): JsonResponse
    {
        try {
            $stats = MarketData::getMarketDataStats();
            
            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Market data statistics retrieved successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Market Data Stats Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to get market data statistics'
            ], 500);
        }
    }

    /**
     * Filter market data to show major indices first, then additional symbols
     * @param array $marketData
     * @return array
     */
    private function filterToMajorIndices(array $marketData): array
    {
        $prioritySymbols = [
            // Major indices first
            'NIFTY 50', 'NIFTY BANK', 'SENSEX',
            // Popular NSE stocks (50+ symbols)
            'RELIANCE', 'TCS', 'HDFCBANK', 'ICICIBANK', 'HINDUNILVR', 'ITC', 'KOTAKBANK', 'SBIN', 'BHARTIARTL', 'LT',
            'AXISBANK', 'ASIANPAINT', 'MARUTI', 'NESTLEIND', 'ULTRACEMCO', 'SUNPHARMA', 'TITAN', 'POWERGRID', 'NTPC', 'TECHM',
            'WIPRO', 'ONGC', 'TATAMOTORS', 'BAJFINANCE', 'BAJAJFINSV', 'BAJAJ-AUTO', 'DRREDDY', 'CIPLA', 'COALINDIA', 'BPCL',
            'HCLTECH', 'INFY', 'INDUSINDBK', 'GRASIM', 'JSWSTEEL', 'TATASTEEL', 'ADANIENT', 'ADANIPORTS', 'ADANIGREEN', 'ADANIENSOL',
            'BRITANNIA', 'COLPAL', 'DMART', 'EICHERMOT', 'HDFC', 'HDFCLIFE', 'ICICIGI', 'ICICIPRULI', 'LICHSGFIN', 'M&M',
            'TATACONSUM', 'TATAPOWER', 'UPL', 'VEDL', 'ZEEL', 'APOLLOHOSP', 'DIVISLAB', 'HEROMOTOCO', 'SHREECEM', 'TATACHEM',
            // Additional popular symbols
            'MCXCOMPDEX', 'AARTIIND', 'GILLETTE', 'JKTYRE', 'KAJARIACER', 'MINDTREE', 'OFSS', 'PNB', 'QUICKHEAL', 'UJJIVAN',
            'YESBANK', 'NIFTY-I', 'BANKNIFTY-I', 'UPL-I', 'VEDL-I', 'VOLTAS-I', 'ZEEL-I', 'CRUDEOIL-I', 'GOLDM-I', 'SILVERM-I',
            'COPPER-I', 'SILVER-I', 'NIFTY NEXT 50', 'NIFTY 200', 'NIFTY 500', 'NIFTY MIDCAP 100', 'NIFTY SMALLCAP 100'
        ];
        
        $filteredData = [];
        
        // Add symbols in priority order
        foreach ($prioritySymbols as $symbol) {
            if (isset($marketData[$symbol])) {
                $filteredData[$symbol] = $marketData[$symbol];
            }
        }
        
        Log::info("MarketDataController: Filtered to " . count($filteredData) . " real symbols (no synthetic fallback)");
        
        return $filteredData;
    }

    /**
     * Test method for debugging option chain data
     */
    public function testOptionChain($symbol): JsonResponse
    {
        try {
            Log::info("Testing option chain for symbol: {$symbol}");
            
            // Get option chain data
            $result = $this->freeMarketDataService->getOptionChain($symbol);
            
            // Log detailed information
            if ($result['success'] && !empty($result['data'])) {
                $sampleOption = $result['data'][0] ?? null;
                Log::info("Sample option data: " . json_encode($sampleOption));
                
                return response()->json([
                    'success' => true,
                    'message' => 'Option chain data retrieved',
                    'symbol' => $symbol,
                    'total_options' => count($result['data']),
                    'data_source' => $result['source'] ?? 'Unknown',
                    'sample_option' => $sampleOption,
                    'first_5_options' => array_slice($result['data'], 0, 5)
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'No data available',
                    'symbol' => $symbol,
                    'error' => $result['message'] ?? 'Unknown error'
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Test option chain error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'symbol' => $symbol
            ]);
        }
    }

    /** Normalize expiry to YYYY-MM-DD (accepts Y-m-d or Ymd). */
    private function normalizeExpiryDate(?string $expiry): ?string
    {
        $expiry = trim((string) $expiry);
        if ($expiry === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry)) {
            return $expiry;
        }
        if (preg_match('/^\d{8}$/', $expiry)) {
            return substr($expiry, 0, 4) . '-' . substr($expiry, 4, 2) . '-' . substr($expiry, 6, 2);
        }
        try {
            return \Carbon\Carbon::parse($expiry)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}