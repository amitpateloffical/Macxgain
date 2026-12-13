<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic trade leverage from app_settings.
 * Defaults: Options 5x, Cash/Equity 10x (Angel One / Groww style).
 */
class TradingLeverage
{
    public const OPTIONS_KEY = 'options_leverage';
    public const CASH_KEY = 'cash_leverage';

    public const OPTIONS_DEFAULT = 5.0;
    public const CASH_DEFAULT = 10.0;

    public const MIN = 1.0;
    public const MAX = 20.0;
    public const STEP = 0.5;

    public static function options(): float
    {
        return self::read(self::OPTIONS_KEY, self::OPTIONS_DEFAULT);
    }

    public static function cash(): float
    {
        return self::read(self::CASH_KEY, self::CASH_DEFAULT);
    }

    public static function forOptionType(?string $optionType): float
    {
        $t = strtoupper(trim((string) $optionType));
        $isOptions = in_array($t, ['CALL', 'PUT', 'CE', 'PE'], true);

        return max(1.0, $isOptions ? self::options() : self::cash());
    }

    public static function requiredMargin(float $orderValue, ?string $optionType): float
    {
        $leverage = self::forOptionType($optionType);

        return round(max(0, $orderValue) / $leverage, 2);
    }

    public static function setOptions(float $value): void
    {
        self::write(self::OPTIONS_KEY, $value);
    }

    public static function setCash(float $value): void
    {
        self::write(self::CASH_KEY, $value);
    }

    public static function isValidStep(float $value): bool
    {
        return fmod($value * 2, 1.0) === 0.0;
    }

    private static function read(string $key, float $default): float
    {
        try {
            if (!Schema::hasTable('app_settings')) {
                return $default;
            }
            $raw = DB::table('app_settings')->where('key', $key)->value('value');
            if ($raw === null || $raw === '') {
                return $default;
            }
            $n = (float) $raw;
            if ($n < self::MIN) {
                return self::MIN;
            }
            if ($n > self::MAX) {
                return self::MAX;
            }

            return $n;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private static function write(string $key, float $value): void
    {
        $exists = DB::table('app_settings')->where('key', $key)->exists();
        if ($exists) {
            DB::table('app_settings')->where('key', $key)->update([
                'value' => (string) $value,
                'updated_at' => now(),
            ]);
            return;
        }

        DB::table('app_settings')->insert([
            'key' => $key,
            'value' => (string) $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
