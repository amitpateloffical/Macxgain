<?php

namespace App\Services;

use App\Models\AiPredictionTip;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiPredictionService
{
    private const UNDERLYINGS = ['NIFTY', 'BANKNIFTY'];

    private const WEIGHT_SPOT = 0.50;
    private const WEIGHT_PCR = 0.30;
    private const WEIGHT_ATM = 0.20;

    private const NEUTRAL_BAND = 25;
    private const STRONG_BAND = 50;

    public function __construct(
        private FreeMarketDataService $marketData,
        private MarketStatusService $marketStatus,
    ) {}

    /**
     * Global master switch (AI_PREDICTIONS_ENABLED in .env).
     */
    public function isFeatureEnabled(): bool
    {
        return (bool) config('services.ai_predictions.enabled', true);
    }

    /**
     * Prediction window: weekdays 09:15–15:15 IST (skip open noise, freeze before close).
     */
    public function isPredictionWindowOpen(): bool
    {
        if (!$this->isFeatureEnabled()) {
            return false;
        }
        $now = Carbon::now('Asia/Kolkata');
        if ($now->isWeekend()) {
            return false;
        }
        if (!$this->marketStatus->isMarketLive()) {
            return false;
        }
        $t = $now->format('H:i:s');
        return $t >= '09:15:00' && $t <= '15:15:00';
    }

    /**
     * Generate / upsert today's tips for NIFTY + BANKNIFTY.
     */
    public function generateTips(bool $force = false): array
    {
        if (!$this->isFeatureEnabled()) {
            return [
                'success' => false,
                'message' => 'AI Predictions are temporarily disabled',
                'feature_enabled' => false,
                'tips' => [],
            ];
        }

        if (!$force && !$this->isPredictionWindowOpen()) {
            return [
                'success' => false,
                'message' => 'Outside AI prediction window (09:15–15:15 IST, market open)',
                'tips' => [],
            ];
        }

        $sessionDate = Carbon::now('Asia/Kolkata')->toDateString();

        // New day = only today's tips visible; purge older sessions
        $this->clearPreviousSessions($sessionDate);

        $results = [];

        foreach (self::UNDERLYINGS as $underlying) {
            try {
                $results[$underlying] = $this->generateForUnderlying($underlying, $sessionDate);
            } catch (\Throwable $e) {
                Log::error("AiPredictionService: {$underlying} failed: " . $e->getMessage());
                $results[$underlying] = [
                    'success' => false,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return [
            'success' => true,
            'session_date' => $sessionDate,
            'tips' => $results,
        ];
    }

    /**
     * Drop tips from previous market days so users only see fresh daily setups.
     */
    public function clearPreviousSessions(?string $keepDate = null): int
    {
        $keepDate = $keepDate ?: Carbon::now('Asia/Kolkata')->toDateString();
        return AiPredictionTip::query()
            ->where('market_session_date', '<', $keepDate)
            ->delete();
    }

    public function todaysActiveTips(): array
    {
        $sessionDate = Carbon::now('Asia/Kolkata')->toDateString();

        return AiPredictionTip::query()
            ->where('market_session_date', $sessionDate)
            ->where('status', 'active')
            ->orderBy('underlying')
            ->get()
            ->all();
    }

    private function generateForUnderlying(string $underlying, string $sessionDate): array
    {
        $chainResp = $this->marketData->getOptionChain($underlying);
        if (empty($chainResp['success']) || empty($chainResp['data'])) {
            return ['success' => false, 'message' => 'No option chain data'];
        }

        $options = $chainResp['data'];
        $spot = (float) ($chainResp['underlying_price'] ?? $chainResp['spot'] ?? 0);
        if ($spot <= 0) {
            $spot = $this->inferSpotFromChain($options);
        }
        if ($spot <= 0) {
            return ['success' => false, 'message' => 'Invalid spot price'];
        }

        $expiry = $this->resolveExpiry($chainResp, $options);
        $strikeStep = $underlying === 'BANKNIFTY' ? 100.0 : 50.0;
        $atm = $this->nearestStrike($spot, $options, $strikeStep);
        if ($atm <= 0) {
            return ['success' => false, 'message' => 'ATM strike not found'];
        }

        $spotScore = $this->spotMomentumScore($underlying, $spot, $options);
        $pcrScore = $this->pcrBiasScore($options);
        $atmScore = $this->atmRelativeScore($options, $atm);

        $score = round(
            ($spotScore * self::WEIGHT_SPOT)
            + ($pcrScore * self::WEIGHT_PCR)
            + ($atmScore * self::WEIGHT_ATM),
            2
        );

        $drivers = [
            'spot_score' => $spotScore,
            'pcr_score' => $pcrScore,
            'atm_score' => $atmScore,
            'spot' => $spot,
            'atm' => $atm,
            'pcr' => $this->computePcr($options),
        ];

        if (abs($score) < self::NEUTRAL_BAND) {
            $this->upsertNoTrade($underlying, $sessionDate, $score, $spot, $drivers, $expiry);
            return [
                'success' => true,
                'status' => 'no_trade',
                'score' => $score,
                'message' => 'No clear setup',
            ];
        }

        $side = $score >= 0 ? 'CE' : 'PE';
        $strike = $this->pickStrike($spot, $atm, $side, abs($score), $strikeStep, $options);
        $premium = $this->optionLtp($options, $strike, $side);
        if ($premium <= 0) {
            return ['success' => false, 'message' => "No LTP for {$strike} {$side}"];
        }

        $strong = abs($score) >= self::STRONG_BAND;
        $targetPct = $strong ? 0.40 : 0.25;
        $stopPct = $strong ? 0.30 : 0.20;
        $confidence = $strong ? 'High' : 'Medium';

        $entry = round($premium, 2);
        $target = round($premium * (1 + $targetPct), 2);
        $stop = round(max($premium * (1 - $stopPct), 0.05), 2);

        $title = "Buy {$underlying} {$this->fmtStrike($strike)} {$side}";
        $templateReason = $this->templateReason($underlying, $side, $score, $drivers);
        $reason = $this->openaiReason([
            'underlying' => $underlying,
            'side' => $side,
            'strike' => $strike,
            'expiry' => $expiry,
            'score' => $score,
            'drivers' => $drivers,
        ]) ?: $templateReason;

        $existing = AiPredictionTip::query()
            ->where('underlying', $underlying)
            ->where('market_session_date', $sessionDate)
            ->first();

        // Same tip → only refresh timestamp (avoid UI flicker)
        if (
            $existing
            && $existing->status === 'active'
            && $existing->side === $side
            && (float) $existing->strike === (float) $strike
        ) {
            $existing->update([
                'entry_hint' => $entry,
                'target_hint' => $target,
                'stop_hint' => $stop,
                'confidence' => $confidence,
                'score' => $score,
                'spot' => $spot,
                'reason' => $reason,
                'raw_signal' => $drivers,
                'generated_at' => now(),
            ]);
            return ['success' => true, 'status' => 'active', 'tip' => $existing->fresh(), 'unchanged' => true];
        }

        $payload = [
            'underlying' => $underlying,
            'side' => $side,
            'strike' => $strike,
            'expiry' => $expiry,
            'entry_hint' => $entry,
            'target_hint' => $target,
            'stop_hint' => $stop,
            'confidence' => $confidence,
            'title' => $title,
            'reason' => $reason,
            'score' => $score,
            'spot' => $spot,
            'raw_signal' => $drivers,
            'status' => 'active',
            'generated_at' => now(),
            'market_session_date' => $sessionDate,
        ];

        $tip = AiPredictionTip::updateOrCreate(
            ['underlying' => $underlying, 'market_session_date' => $sessionDate],
            $payload
        );

        return ['success' => true, 'status' => 'active', 'tip' => $tip];
    }

    private function upsertNoTrade(
        string $underlying,
        string $sessionDate,
        float $score,
        float $spot,
        array $drivers,
        ?string $expiry
    ): void {
        AiPredictionTip::updateOrCreate(
            ['underlying' => $underlying, 'market_session_date' => $sessionDate],
            [
                'underlying' => $underlying,
                'side' => 'CE',
                'strike' => 0,
                'expiry' => $expiry,
                'entry_hint' => null,
                'target_hint' => null,
                'stop_hint' => null,
                'confidence' => 'Low',
                'title' => "No clear setup — {$underlying}",
                'reason' => 'Spot, PCR and ATM option strength are mixed. Waiting for a clearer move.',
                'score' => $score,
                'spot' => $spot,
                'raw_signal' => $drivers,
                'status' => 'no_trade',
                'generated_at' => now(),
                'market_session_date' => $sessionDate,
            ]
        );
    }

    private function spotMomentumScore(string $underlying, float $spot, array $options): float
    {
        $chg = null;

        // Prefer live market quote % change (data may be keyed by symbol)
        try {
            $live = $this->marketData->getLiveMarketData([$underlying]);
            $rows = $live['data'] ?? [];
            if (is_array($rows)) {
                foreach ($rows as $key => $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $sym = strtoupper((string) ($row['symbol'] ?? $key ?? ''));
                    $aliases = [$underlying, 'NIFTY 50', 'NIFTY50', 'NIFTY BANK', 'BANK NIFTY'];
                    $match = $sym === $underlying
                        || str_contains($sym, $underlying)
                        || ($underlying === 'NIFTY' && (str_contains($sym, 'NIFTY 50') || $sym === 'NIFTY50'))
                        || ($underlying === 'BANKNIFTY' && (str_contains($sym, 'BANK') || str_contains($sym, 'NIFTY BANK')));
                    if ($match && isset($row['change_percent'])) {
                        $chg = (float) $row['change_percent'];
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Fallback: average CE/PE day change near ATM as soft proxy
        if ($chg === null) {
            $atm = $this->nearestStrike($spot, $options, $underlying === 'BANKNIFTY' ? 100.0 : 50.0);
            $ce = $this->findOption($options, $atm, 'CE');
            $pe = $this->findOption($options, $atm, 'PE');
            $ceChg = (float) ($ce['change_percent'] ?? 0);
            $peChg = (float) ($pe['change_percent'] ?? 0);
            // Rising CE / falling PE ≈ bullish index
            $chg = ($ceChg - $peChg) / 10;
        }

        $abs = abs($chg);
        if ($abs < 0.15) {
            $mag = ($abs / 0.15) * 20; // 0..20
        } elseif ($abs < 0.40) {
            $mag = 20 + (($abs - 0.15) / 0.25) * 40; // 20..60
        } else {
            $mag = min(100, 60 + (($abs - 0.40) / 0.60) * 40); // 60..100
        }

        return $chg >= 0 ? $mag : -$mag;
    }

    private function pcrBiasScore(array $options): float
    {
        $pcr = $this->computePcr($options);
        if ($pcr === null) {
            return 0;
        }
        // PCR > 1.1 bullish, < 0.9 bearish
        if ($pcr >= 1.3) {
            return 100;
        }
        if ($pcr >= 1.1) {
            return 40 + (($pcr - 1.1) / 0.2) * 60;
        }
        if ($pcr <= 0.7) {
            return -100;
        }
        if ($pcr <= 0.9) {
            return -40 - ((0.9 - $pcr) / 0.2) * 60;
        }
        // 0.9–1.1 neutral zone mapped to small score
        return (($pcr - 1.0) / 0.1) * 25;
    }

    private function atmRelativeScore(array $options, float $atm): float
    {
        $ce = $this->findOption($options, $atm, 'CE');
        $pe = $this->findOption($options, $atm, 'PE');
        if (!$ce || !$pe) {
            return 0;
        }

        $ceChg = (float) ($ce['change_percent'] ?? 0);
        $peChg = (float) ($pe['change_percent'] ?? 0);
        $diff = $ceChg - $peChg; // + = CE stronger = bullish

        // Map ~±20% relative to ±100
        return max(-100, min(100, $diff * 4));
    }

    private function computePcr(array $options): ?float
    {
        $callOi = 0;
        $putOi = 0;
        $callVol = 0;
        $putVol = 0;

        foreach ($options as $opt) {
            $type = strtoupper((string) ($opt['option_type'] ?? $opt['type'] ?? ''));
            $oi = (int) ($opt['oi'] ?? $opt['open_interest'] ?? 0);
            $vol = (int) ($opt['volume'] ?? 0);
            if ($type === 'CE' || $type === 'CALL') {
                $callOi += $oi;
                $callVol += $vol;
            } elseif ($type === 'PE' || $type === 'PUT') {
                $putOi += $oi;
                $putVol += $vol;
            }
        }

        if ($callOi > 0) {
            return $putOi / $callOi;
        }
        if ($callVol > 0) {
            return $putVol / $callVol;
        }
        return null;
    }

    private function pickStrike(
        float $spot,
        float $atm,
        string $side,
        float $absScore,
        float $step,
        array $options
    ): float {
        if ($absScore >= self::STRONG_BAND) {
            return $atm;
        }

        // Mild: 1 strike OTM
        $otm = $side === 'CE' ? $atm + $step : $atm - $step;
        if ($this->optionLtp($options, $otm, $side) > 0) {
            return $otm;
        }
        return $atm;
    }

    private function nearestStrike(float $spot, array $options, float $step): float
    {
        $strikes = [];
        foreach ($options as $opt) {
            $s = (float) ($opt['strike_price'] ?? $opt['strike'] ?? 0);
            if ($s > 0) {
                $strikes[$s] = true;
            }
        }
        if (empty($strikes)) {
            return round($spot / $step) * $step;
        }
        $best = null;
        $bestDist = PHP_FLOAT_MAX;
        foreach (array_keys($strikes) as $s) {
            $d = abs($s - $spot);
            if ($d < $bestDist) {
                $bestDist = $d;
                $best = $s;
            }
        }
        return (float) $best;
    }

    private function findOption(array $options, float $strike, string $side): ?array
    {
        foreach ($options as $opt) {
            $s = (float) ($opt['strike_price'] ?? $opt['strike'] ?? 0);
            $type = strtoupper((string) ($opt['option_type'] ?? $opt['type'] ?? ''));
            $norm = ($type === 'CALL') ? 'CE' : (($type === 'PUT') ? 'PE' : $type);
            if (abs($s - $strike) < 0.01 && $norm === $side) {
                return $opt;
            }
        }
        return null;
    }

    private function optionLtp(array $options, float $strike, string $side): float
    {
        $opt = $this->findOption($options, $strike, $side);
        if (!$opt) {
            return 0;
        }
        return (float) ($opt['ltp'] ?? $opt['last_price'] ?? 0);
    }

    private function inferSpotFromChain(array $options): float
    {
        $strikes = [];
        foreach ($options as $opt) {
            $s = (float) ($opt['strike_price'] ?? $opt['strike'] ?? 0);
            if ($s > 0) {
                $strikes[] = $s;
            }
        }
        if (empty($strikes)) {
            return 0;
        }
        sort($strikes);
        return $strikes[(int) floor(count($strikes) / 2)];
    }

    private function resolveExpiry(array $chainResp, array $options): ?string
    {
        $expiry = $chainResp['expiry'] ?? null;
        if (!$expiry && !empty($options[0]['expiry'])) {
            $expiry = $options[0]['expiry'];
        }
        if (!$expiry) {
            return null;
        }
        try {
            return Carbon::parse($expiry)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fmtStrike(float $strike): string
    {
        return abs($strike - round($strike)) < 0.001
            ? (string) (int) round($strike)
            : rtrim(rtrim(number_format($strike, 2, '.', ''), '0'), '.');
    }

    private function templateReason(string $underlying, string $side, float $score, array $drivers): string
    {
        $dir = $side === 'CE' ? 'bullish' : 'bearish';
        $pcr = $drivers['pcr'] !== null ? number_format((float) $drivers['pcr'], 2) : 'n/a';
        return sprintf(
            '%s looks %s (score %s, PCR %s). Prefer %s near ATM/OTM.',
            $underlying,
            $dir,
            number_format($score, 1),
            $pcr,
            $side
        );
    }

    /**
     * OpenAI writes reason text only. Never decides side/strike.
     */
    private function openaiReason(array $payload): ?string
    {
        $apiKey = config('services.openai.api_key');
        if (!$apiKey) {
            return null;
        }

        $model = config('services.openai.model', 'gpt-4o-mini');
        $base = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        try {
            $response = Http::timeout(12)
                ->withToken($apiKey)
                ->acceptJson()
                ->post("{$base}/chat/completions", [
                    'model' => $model,
                    'temperature' => 0.3,
                    'max_tokens' => 80,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You write one short trading tip reason (max 22 words) for Indian index options. Do not invent a different strike or CE/PE. No emoji. No disclaimer.',
                        ],
                        [
                            'role' => 'user',
                            'content' => 'Signal JSON: ' . json_encode($payload),
                        ],
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('AiPredictionService OpenAI HTTP ' . $response->status());
                return null;
            }

            $text = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
            return $text !== '' ? $text : null;
        } catch (\Throwable $e) {
            Log::warning('AiPredictionService OpenAI error: ' . $e->getMessage());
            return null;
        }
    }
}
