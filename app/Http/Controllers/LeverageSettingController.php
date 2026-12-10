<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeverageSettingController extends Controller
{
    private const KEY = 'leverage_multiplier';
    private const MIN = 1.0;
    private const MAX = 10.0;
    private const STEP = 0.5;

    public function show(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'leverage_multiplier' => $this->current(),
                'min' => self::MIN,
                'max' => self::MAX,
                'step' => self::STEP,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        $validated = $request->validate([
            'leverage_multiplier' => ['required', 'numeric', 'min:' . self::MIN, 'max:' . self::MAX],
        ]);

        $value = (float) $validated['leverage_multiplier'];

        // Only steps of 0.5 are allowed (1, 1.5, 2, ... 10)
        if (fmod($value * 2, 1.0) !== 0.0) {
            return response()->json([
                'success' => false,
                'message' => 'Leverage 0.5 ke step mein hona chahiye (jaise 1.5, 2, 3.5).',
            ], 422);
        }

        DB::table('app_settings')->updateOrInsert(
            ['key' => self::KEY],
            ['value' => (string) $value, 'updated_at' => now()]
        );

        return response()->json([
            'success' => true,
            'message' => 'Leverage updated successfully',
            'data' => [
                'leverage_multiplier' => $this->current(),
            ],
        ]);
    }

    private function current(): float
    {
        $value = DB::table('app_settings')->where('key', self::KEY)->value('value');

        return $value === null ? self::MIN : (float) $value;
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
