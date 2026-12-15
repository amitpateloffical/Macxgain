<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class OptionChain extends Model
{
    protected $fillable = [
        'symbol',
        'expiry_date',
        'option_type',
        'strike_price',
        'ltp',
        'bid',
        'ask',
        'volume',
        'oi',
        'data_timestamp',
        'data_source',
        'raw_data',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'strike_price' => 'decimal:4',
        'ltp' => 'decimal:4',
        'bid' => 'decimal:4',
        'ask' => 'decimal:4',
        'volume' => 'integer',
        'oi' => 'integer',
        'data_timestamp' => 'datetime',
    ];

    public function setRawDataAttribute($value)
    {
        if ($value !== null) {
            $this->attributes['raw_data'] = Crypt::encryptString(json_encode($value));
        }
    }

    public function getRawDataAttribute($value)
    {
        if ($value !== null) {
            try {
                return json_decode(Crypt::decryptString($value), true);
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    /**
     * Bulk upsert option chain rows (avoids N× updateOrCreate round-trips).
     * Hot path skips raw_data — encrypting longtext on every tick was the main DB cost.
     */
    public static function storeChain(string $symbol, string $expiryYmd, array $options, string $dataSource = 'Upstox')
    {
        $expiryYmd = self::normalizeExpiryYmd($expiryYmd);
        $expiryDate = Carbon::createFromFormat('Ymd', $expiryYmd)->toDateString();
        $now = now();
        $nowStr = $now->toDateTimeString();

        $rows = [];
        foreach ($options as $row) {
            $optionType = strtoupper((string) ($row['option_type'] ?? ''));
            if ($optionType === '' || !isset($row['strike_price'])) {
                continue;
            }

            $ts = $nowStr;
            if (!empty($row['timestamp'])) {
                try {
                    $ts = Carbon::parse($row['timestamp'])->toDateTimeString();
                } catch (\Throwable $e) {
                    $ts = $nowStr;
                }
            }

            // Volumes/OI on liquid indices can exceed PHP signed 32-bit INT
            $volume = max(0, (int) ($row['volume'] ?? 0));
            $oi = max(0, (int) ($row['oi'] ?? ($row['open_interest'] ?? 0)));

            $rows[] = [
                'symbol' => $symbol,
                'expiry_date' => $expiryDate,
                'option_type' => $optionType,
                'strike_price' => (float) $row['strike_price'],
                'ltp' => (float) ($row['ltp'] ?? 0),
                'bid' => (float) ($row['bid'] ?? 0),
                'ask' => (float) ($row['ask'] ?? 0),
                'volume' => $volume,
                'oi' => $oi,
                'data_timestamp' => $ts,
                'data_source' => $dataSource,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];
        }

        if ($rows === []) {
            return 0;
        }

        // Dedupe by unique key (last row wins) so upsert never sees duplicate keys in one batch
        $unique = [];
        foreach ($rows as $row) {
            $key = $row['symbol'] . '|' . $row['expiry_date'] . '|' . $row['option_type'] . '|' . $row['strike_price'];
            $unique[$key] = $row;
        }
        $rows = array_values($unique);

        try {
            foreach (array_chunk($rows, 250) as $chunk) {
                DB::table('option_chains')->upsert(
                    $chunk,
                    ['symbol', 'expiry_date', 'option_type', 'strike_price'],
                    ['ltp', 'bid', 'ask', 'volume', 'oi', 'data_timestamp', 'data_source', 'updated_at']
                );
            }
        } catch (\Throwable $e) {
            Log::error('OptionChain store error: ' . $e->getMessage());
            return 0;
        }

        Cache::forget(self::cacheKey($symbol, $expiryYmd));
        return count($rows);
    }

    public static function getChain(string $symbol, string $expiryYmd, bool $useCache = true)
    {
        $cacheKey = self::cacheKey($symbol, $expiryYmd);
        if ($useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $expiryDate = Carbon::createFromFormat('Ymd', self::normalizeExpiryYmd($expiryYmd))->toDateString();
        // Equality on expiry_date (not whereDate) so uniq/symbol+expiry index can be used
        $rows = self::where('symbol', $symbol)
            ->where('expiry_date', $expiryDate)
            ->orderBy('strike_price')
            ->get();

        $data = $rows->map(function ($item) {
            return [
                'symbol' => $item->symbol,
                'expiry' => $item->expiry_date->format('Ymd'),
                'option_type' => $item->option_type,
                'strike_price' => (float) $item->strike_price,
                'ltp' => (float) $item->ltp,
                'bid' => (float) $item->bid,
                'ask' => (float) $item->ask,
                'volume' => (int) $item->volume,
                'oi' => (int) $item->oi,
                'timestamp' => $item->data_timestamp?->toISOString(),
                'data_source' => $item->data_source,
            ];
        })->toArray();

        Cache::put($cacheKey, $data, 90);
        return $data;
    }

    public static function latestTimestamp(string $symbol, string $expiryYmd)
    {
        $expiryDate = Carbon::createFromFormat('Ymd', self::normalizeExpiryYmd($expiryYmd))->toDateString();
        $ts = self::where('symbol', $symbol)
            ->where('expiry_date', $expiryDate)
            ->max('data_timestamp');
        return $ts ? Carbon::parse($ts) : null;
    }

    public static function isFresh(string $symbol, string $expiryYmd, int $minutes = 5): bool
    {
        $ts = self::latestTimestamp($symbol, $expiryYmd);
        if (!$ts) { return false; }
        return $ts->diffInMinutes(now()) <= $minutes;
    }

    private static function cacheKey(string $symbol, string $expiryYmd): string
    {
        return 'option_chain_' . strtoupper($symbol) . '_' . self::normalizeExpiryYmd($expiryYmd);
    }

    private static function normalizeExpiryYmd(string $expiry): string
    {
        $expiry = trim($expiry);
        if (preg_match('/^\d{8}$/', $expiry)) {
            return $expiry;
        }
        return Carbon::parse($expiry)->format('Ymd');
    }
}
