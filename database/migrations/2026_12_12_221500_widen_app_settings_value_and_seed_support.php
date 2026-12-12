<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::statement('ALTER TABLE app_settings MODIFY value TEXT NULL');
        }

        $now = now();
        foreach ([
            'support_emails' => '[]',
            'support_phones' => '[]',
            'support_whatsapp' => '[]',
        ] as $key => $value) {
            $exists = DB::table('app_settings')->where('key', $key)->exists();
            if (!$exists) {
                DB::table('app_settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('app_settings')->whereIn('key', [
            'support_emails',
            'support_phones',
            'support_whatsapp',
        ])->delete();

        if (Schema::hasTable('app_settings')) {
            DB::statement('ALTER TABLE app_settings MODIFY value VARCHAR(255) NULL');
        }
    }
};
