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

        $exists = DB::table('app_settings')->where('key', 'site_title')->exists();
        if (!$exists) {
            DB::table('app_settings')->insert([
                'key' => 'site_title',
                'value' => 'Good Trade - Trading with AI and Gain Profit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('app_settings')->where('key', 'site_title')->delete();
    }
};
