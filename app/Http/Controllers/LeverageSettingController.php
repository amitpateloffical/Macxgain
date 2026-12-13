<?php

namespace App\Http\Controllers;

use App\Support\TradingLeverage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeverageSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'data' => $this->payload(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        $validated = $request->validate([
            'options_leverage' => [
                'required',
                'numeric',
                'min:' . TradingLeverage::MIN,
                'max:' . TradingLeverage::MAX,
            ],
            'cash_leverage' => [
                'required',
                'numeric',
                'min:' . TradingLeverage::MIN,
                'max:' . TradingLeverage::MAX,
            ],
        ]);

        $options = (float) $validated['options_leverage'];
        $cash = (float) $validated['cash_leverage'];

        if (!TradingLeverage::isValidStep($options) || !TradingLeverage::isValidStep($cash)) {
            return response()->json([
                'success' => false,
                'message' => 'Leverage 0.5 ke step mein hona chahiye (jaise 1.5, 2, 5, 10).',
            ], 422);
        }

        TradingLeverage::setOptions($options);
        TradingLeverage::setCash($cash);

        return response()->json([
            'success' => true,
            'message' => 'Leverage updated successfully',
            'data' => $this->payload(),
        ]);
    }

    private function payload(): array
    {
        return [
            'options_leverage' => TradingLeverage::options(),
            'cash_leverage' => TradingLeverage::cash(),
            'defaults' => [
                'options_leverage' => TradingLeverage::OPTIONS_DEFAULT,
                'cash_leverage' => TradingLeverage::CASH_DEFAULT,
            ],
            'min' => TradingLeverage::MIN,
            'max' => TradingLeverage::MAX,
            'step' => TradingLeverage::STEP,
            // Backward-compatible alias (legacy single multiplier UI)
            'leverage_multiplier' => TradingLeverage::options(),
        ];
    }

    private function isAdmin(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && (bool) $user->is_admin;
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized. Admin access required.',
        ], 403);
    }
}
