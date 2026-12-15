<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('option_chains')) {
            return;
        }

        // Index option volumes can exceed signed INT (e.g. NIFTY > 2.1B)
        DB::statement('ALTER TABLE option_chains MODIFY volume BIGINT UNSIGNED NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE option_chains MODIFY oi BIGINT UNSIGNED NOT NULL DEFAULT 0');
    }

    public function down(): void
    {
        if (!Schema::hasTable('option_chains')) {
            return;
        }

        DB::statement('ALTER TABLE option_chains MODIFY volume INT NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE option_chains MODIFY oi INT NOT NULL DEFAULT 0');
    }
};
