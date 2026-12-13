<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_settings')) {
            return;
        }

        $now = now();
        $rows = [
            ['key' => 'options_leverage', 'value' => '5'],
            ['key' => 'cash_leverage', 'value' => '10'],
        ];

        foreach ($rows as $row) {
            $exists = DB::table('app_settings')->where('key', $row['key'])->exists();
            if (!$exists) {
                DB::table('app_settings')->insert([
                    'key' => $row['key'],
                    'value' => $row['value'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_settings')) {
            return;
        }

        DB::table('app_settings')->whereIn('key', ['options_leverage', 'cash_leverage'])->delete();
    }
};
