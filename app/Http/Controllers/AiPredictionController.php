<?php

namespace App\Http\Controllers;

use App\Models\AiPredictionTip;
use App\Models\User;
use App\Services\AiPredictionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiPredictionController extends Controller
{
    public function today(Request $request, AiPredictionService $service)
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if (!$service->isFeatureEnabled()) {
            return response()->json([
                'success' => true,
                'feature_enabled' => false,
                'enabled' => false,
                'tips' => [],
                'message' => 'AI Predictions are temporarily paused',
            ]);
        }

        if (!$user->ai_predictions_enabled) {
            return response()->json([
                'success' => true,
                'feature_enabled' => true,
                'enabled' => false,
                'tips' => [],
                'message' => 'AI predictions are not enabled for this account',
            ]);
        }

        $sessionDate = Carbon::now('Asia/Kolkata')->toDateString();
        // Ensure previous days are cleared so UI only shows today's tips
        $service->clearPreviousSessions($sessionDate);

        $tips = AiPredictionTip::query()
            ->where('market_session_date', $sessionDate)
            ->where('status', 'active')
            ->orderBy('underlying')
            ->get()
            ->map(fn (AiPredictionTip $t) => $this->serializeTip($t))
            ->values();

        return response()->json([
            'success' => true,
            'feature_enabled' => true,
            'enabled' => true,
            'window_open' => $service->isPredictionWindowOpen(),
            'session_date' => $sessionDate,
            'tips' => $tips,
            'disclaimer' => 'Informational only. Not investment advice. Markets involve risk.',
        ]);
    }

    /**
     * Admin desk: same tips users receive today (+ no_trade rows) and AI-enabled users.
     */
    public function adminIndex(Request $request, AiPredictionService $service)
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (!$user || !$user->is_admin) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $featureEnabled = $service->isFeatureEnabled();
        $sessionDate = Carbon::now('Asia/Kolkata')->toDateString();

        if ($featureEnabled) {
            $service->clearPreviousSessions($sessionDate);
        }

        $tips = $featureEnabled
            ? AiPredictionTip::query()
                ->where('market_session_date', $sessionDate)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderBy('underlying')
                ->get()
                ->map(fn (AiPredictionTip $t) => $this->serializeTip($t))
                ->values()
            : collect();

        $enabledUsers = User::query()
            ->where('ai_predictions_enabled', true)
            ->where(function ($q) {
                $q->where('is_admin', false)->orWhereNull('is_admin');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'feature_enabled' => $featureEnabled,
            'window_open' => $service->isPredictionWindowOpen(),
            'session_date' => $sessionDate,
            'tips' => $tips,
            'enabled_users' => $enabledUsers,
            'message' => $featureEnabled ? null : 'AI Predictions are temporarily paused on this server',
            'disclaimer' => 'Informational only. Not investment advice. Markets involve risk.',
        ]);
    }

    public function generate(Request $request, AiPredictionService $service)
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (!$user || !$user->is_admin) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        if (!$service->isFeatureEnabled()) {
            return response()->json([
                'success' => false,
                'feature_enabled' => false,
                'message' => 'AI Predictions are temporarily disabled',
            ], 403);
        }

        $force = (bool) $request->boolean('force');
        $result = $service->generateTips($force);

        return response()->json($result);
    }

    private function serializeTip(AiPredictionTip $t): array
    {
        return [
            'id' => $t->id,
            'underlying' => $t->underlying,
            'side' => $t->side,
            'strike' => $t->strike,
            'expiry' => optional($t->expiry)->toDateString(),
            'entry_hint' => $t->entry_hint,
            'target_hint' => $t->target_hint,
            'stop_hint' => $t->stop_hint,
            'confidence' => $t->confidence,
            'title' => $t->title,
            'reason' => $t->reason,
            'score' => $t->score,
            'spot' => $t->spot,
            'status' => $t->status,
            'generated_at' => optional($t->generated_at)?->toIso8601String(),
            'market_session_date' => optional($t->market_session_date)->toDateString(),
        ];
    }
}
