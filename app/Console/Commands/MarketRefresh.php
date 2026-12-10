<?php

namespace App\Console\Commands;

use App\Jobs\FetchMarketDataJob;
use App\Models\MarketData;
use Illuminate\Console\Command;

/**
 * Fetches fresh market data (live feed / free APIs) and stores it in MySQL + Redis.
 * Started in the background by the stock market page when stored data is stale.
 */
class MarketRefresh extends Command
{
    protected $signature = 'market:refresh {--closing : One-time post-close sync (allowed when market is closed)}';

    protected $description = 'Fetch latest market data and store it in the database and Redis';

    public function handle(): int
    {
        if ($this->option('closing')) {
            $closingSyncAt = now('Asia/Kolkata')->setTime(15, 40, 0);
            $newest = MarketData::getLatestDataTimestamp();

            // Already synced after 3:40 PM today: stop retrying
            if ($newest && $newest->copy()->setTimezone('Asia/Kolkata')->greaterThanOrEqualTo($closingSyncAt)) {
                $this->info('Closing sync already done - skipping');
                return self::SUCCESS;
            }
        }

        // Job itself checks market status; NSE/Yahoo are only called while open (or for --closing)
        FetchMarketDataJob::dispatchSync((bool) $this->option('closing'));

        if ($this->option('closing')) {
            $after = MarketData::getLatestDataTimestamp();
            $ok = $after && $after->copy()->setTimezone('Asia/Kolkata')->greaterThanOrEqualTo(now('Asia/Kolkata')->setTime(15, 40, 0));
            $this->info($ok ? 'Closing sync stored' : 'Closing sync not stored yet - will retry next minute');
        }
        $this->info('Market data refresh finished at ' . now()->toDateTimeString());

        return self::SUCCESS;
    }
}
