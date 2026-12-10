<?php

namespace App\Console\Commands;

use App\Jobs\FetchMarketDataJob;
use Illuminate\Console\Command;

/**
 * Fetches fresh market data (live feed / free APIs) and stores it in MySQL + Redis.
 * Started in the background by the stock market page when stored data is stale.
 */
class MarketRefresh extends Command
{
    protected $signature = 'market:refresh';

    protected $description = 'Fetch latest market data and store it in the database and Redis';

    public function handle(): int
    {
        FetchMarketDataJob::dispatchSync();
        $this->info('Market data refreshed at ' . now()->toDateTimeString());

        return self::SUCCESS;
    }
}
