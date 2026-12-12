<?php

namespace App\Console\Commands;

use App\Services\UpstoxAnalyticsService;
use Illuminate\Console\Command;

/**
 * Writes storage/app/upstox_feed_map.json: instrument_key => symbol.
 * The Node feed worker (feed-worker.mjs) reads this file and subscribes to these keys.
 */
class UpstoxFeedMap extends Command
{
    protected $signature = 'upstox:feed-map';

    protected $description = 'Build the Upstox WebSocket instrument map used by the live feed worker';

    public function handle(UpstoxAnalyticsService $upstox): int
    {
        $map = [];
        foreach ($upstox->getDefaultMarketSymbols(250) as $symbol) {
            $key = $upstox->resolveInstrumentKey($symbol);
            if ($key) {
                $map[$key] = $symbol;
            }
        }

        if (empty($map)) {
            $this->error('No instrument keys resolved - map not written.');
            return self::FAILURE;
        }

        $path = storage_path('app/upstox_feed_map.json');
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        rename($tmp, $path);

        $this->info(count($map) . ' instruments written to ' . $path);
        return self::SUCCESS;
    }
}
