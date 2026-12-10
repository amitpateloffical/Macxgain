<?php

namespace App\Http\Controllers;

use App\Models\MarketData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Receives market snapshots pushed by the Python feed scripts
 * (TrueData / NSE). Stores them in MySQL (history + latest) and Redis.
 * Replaces the old market_data.json file hand-off.
 */
class MarketDataIngestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $expected = (string) config('services.market_ingest.token');
        $given = (string) $request->header('X-Ingest-Token', '');

        if ($expected === '' || !hash_equals($expected, $given)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'data' => 'required|array|min:1',
            'data.*' => 'array',
            'is_live' => 'sometimes|boolean',
            'market_status' => 'sometimes|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payload',
                'errors' => $validator->errors(),
            ], 422);
        }

        $isLive = $request->boolean('is_live', true);
        $status = $request->input('market_status', $isLive ? 'OPEN' : 'CLOSED');

        $stored = MarketData::storeMarketData($request->input('data'), $isLive, $status);
        Log::info("MarketDataIngest: stored {$stored} symbols from feed");

        return response()->json([
            'success' => true,
            'stored' => $stored,
            'stored_at' => now()->toISOString(),
        ]);
    }
}
