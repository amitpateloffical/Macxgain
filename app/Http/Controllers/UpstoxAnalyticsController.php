<?php

namespace App\Http\Controllers;

use App\Services\UpstoxAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpstoxAnalyticsController extends Controller
{
    public function __construct(private readonly UpstoxAnalyticsService $upstox)
    {
    }

    public function health(): JsonResponse
    {
        return response()->json($this->upstox->healthCheck());
    }

    public function quotes(Request $request): JsonResponse
    {
        $raw = (string) $request->query('symbols', 'NIFTY 50,NIFTY BANK,SENSEX');
        $symbols = array_values(array_filter(array_map('trim', explode(',', $raw))));

        $result = $this->upstox->getFullMarketQuotes($symbols);
        return response()->json($result, ($result['success'] ?? false) ? 200 : 503);
    }

    public function optionChain(Request $request, string $symbol): JsonResponse
    {
        $expiry = (string) $request->query('expiry', 'current_week');
        $result = $this->upstox->getOptionChain($symbol, $expiry);
        return response()->json($result, ($result['success'] ?? false) ? 200 : 503);
    }

    public function optionContracts(string $symbol): JsonResponse
    {
        $result = $this->upstox->getOptionContracts($symbol);
        return response()->json($result, ($result['success'] ?? false) ? 200 : 503);
    }

    public function intradayCandles(Request $request, string $symbol): JsonResponse
    {
        $unit = (string) $request->query('unit', 'minutes');
        $interval = (int) $request->query('interval', 5);

        $result = $this->upstox->getIntradayCandles($symbol, $unit, $interval);
        return response()->json($result, ($result['success'] ?? false) ? 200 : 503);
    }

    public function historicalCandles(Request $request, string $symbol): JsonResponse
    {
        $unit = (string) $request->query('unit', 'days');
        $interval = (int) $request->query('interval', 1);
        $toDate = $request->query('to');
        $fromDate = $request->query('from');

        $result = $this->upstox->getHistoricalCandles(
            $symbol,
            $unit,
            $interval,
            $toDate ? (string) $toDate : null,
            $fromDate ? (string) $fromDate : null
        );

        return response()->json($result, ($result['success'] ?? false) ? 200 : 503);
    }

    public function chartCandles(Request $request, string $symbol): JsonResponse
    {
        $timeframe = (string) $request->query('timeframe', '5m');
        $result = $this->upstox->getCandlesForChart($symbol, $timeframe);
        return response()->json($result, ($result['success'] ?? false) ? 200 : 503);
    }
}
