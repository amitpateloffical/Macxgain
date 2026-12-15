<?php

namespace App\Jobs;

use App\Models\OptionChain;
use App\Services\FreeMarketDataService;
use App\Services\MarketStatusService;
use App\Services\UpstoxAnalyticsService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class UpdateOptionChainJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Prevent overlapping dispatches while a previous chain update is still running */
    public int $uniqueFor = 45;

    /** @var array<int, string> */
    protected array $symbols;

    /** @var string|null YYYY-MM-DD or null = current_week via Upstox */
    protected ?string $expiry;

    public function __construct($symbols = null, $expiry = null)
    {
        // Liquid index chains Upstox serves reliably for this account (incl. BSE SENSEX)
        $this->symbols = $symbols ?? ['NIFTY', 'NIFTY BANK', 'FINNIFTY', 'MIDCPNIFTY', 'SENSEX'];
        // Never hardcode a dead TrueData expiry like 20250911
        $this->expiry = $expiry ? $this->normalizeExpiryInput((string) $expiry) : null;
    }

    public function handle(): void
    {
        try {
            if (!app(MarketStatusService::class)->externalFetchAllowed()) {
                Log::info('UpdateOptionChainJob: Market closed - skipped option chain fetch');
                return;
            }

            $upstox = app(UpstoxAnalyticsService::class);
            $free = app(FreeMarketDataService::class);
            $expiryArg = $this->expiry ?: 'current_week';

            Log::info('UpdateOptionChainJob: Starting Upstox option chain update for: ' . implode(', ', $this->symbols));

            $updatedCount = 0;

            foreach ($this->symbols as $symbol) {
                try {
                    $result = null;

                    if ($upstox->isConfigured()) {
                        $result = $upstox->getOptionChain($symbol, $expiryArg);
                    }

                    // Fallback: FreeMarketDataService (Upstox/Groww/NSE stack) — never TrueData trial
                    if (empty($result['success']) || empty($result['data'])) {
                        Log::info("UpdateOptionChainJob: Upstox miss for {$symbol}, trying FreeMarketDataService");
                        $result = $free->getOptionChain($symbol, $this->expiry);
                    }

                    if (empty($result['success']) || empty($result['data'])) {
                        Log::warning(
                            "UpdateOptionChainJob: Failed for {$symbol}: " .
                            ($result['message'] ?? $result['error'] ?? 'No data')
                        );
                        continue;
                    }

                    $expiryYmd = $this->toYmd(
                        $result['expiry']
                            ?? ($result['data'][0]['expiry'] ?? null)
                            ?? $this->expiry
                    );

                    if (!$expiryYmd) {
                        Log::warning("UpdateOptionChainJob: No expiry resolved for {$symbol}");
                        continue;
                    }

                    $storeSymbol = $this->storeSymbol($symbol);
                    $stored = OptionChain::storeChain(
                        $storeSymbol,
                        $expiryYmd,
                        $result['data'],
                        $result['source'] ?? 'Upstox'
                    );

                    $updatedCount++;
                    Log::info(
                        "UpdateOptionChainJob: Updated {$storeSymbol} expiry={$expiryYmd} " .
                        "contracts=" . count($result['data']) . " stored={$stored} " .
                        "source=" . ($result['source'] ?? 'unknown')
                    );
                } catch (\Throwable $e) {
                    Log::error("UpdateOptionChainJob: Error updating {$symbol}: " . $e->getMessage());
                }
            }

            Log::info(
                "UpdateOptionChainJob: Completed - Updated {$updatedCount}/" . count($this->symbols) . " symbols"
            );
        } catch (\Throwable $e) {
            Log::error('UpdateOptionChainJob: Fatal error - ' . $e->getMessage());
        }
    }

    private function storeSymbol(string $symbol): string
    {
        $upper = strtoupper(trim($symbol));
        return match ($upper) {
            'NIFTY BANK', 'BANK NIFTY', 'BANKNIFTY' => 'BANKNIFTY',
            'NIFTY 50', 'NIFTY50' => 'NIFTY',
            default => $upper,
        };
    }

    private function normalizeExpiryInput(string $expiry): ?string
    {
        $expiry = trim($expiry);
        if ($expiry === '' || strtolower($expiry) === 'current_week') {
            return null;
        }
        // Reject clearly stale hardcoded TrueData Ymd from 2025 season if somehow passed
        if (preg_match('/^\d{8}$/', $expiry)) {
            try {
                $d = Carbon::createFromFormat('Ymd', $expiry)->startOfDay();
                if ($d->lt(now('Asia/Kolkata')->startOfDay()->subDays(3))) {
                    Log::warning("UpdateOptionChainJob: Ignoring stale expiry {$expiry}, using current_week");
                    return null;
                }
                return $d->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        try {
            return Carbon::parse($expiry)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function toYmd(?string $expiry): ?string
    {
        if (!$expiry) {
            return null;
        }
        $expiry = trim($expiry);
        try {
            if (preg_match('/^\d{8}$/', $expiry)) {
                return Carbon::createFromFormat('Ymd', $expiry)->format('Ymd');
            }
            return Carbon::parse($expiry)->format('Ymd');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
