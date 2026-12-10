<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only history of every market snapshot we receive.
 * `market_data` keeps only the latest row per symbol; this table keeps
 * every tick/fetch so we always know WHAT price was WHEN.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_data_history', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 64);
            $table->decimal('ltp', 15, 4)->default(0);
            $table->decimal('change', 15, 4)->default(0);
            $table->decimal('change_percent', 8, 4)->default(0);
            $table->decimal('high', 15, 4)->default(0);
            $table->decimal('low', 15, 4)->default(0);
            $table->decimal('open', 15, 4)->default(0);
            $table->decimal('prev_close', 15, 4)->default(0);
            $table->decimal('volume', 20, 2)->default(0);
            $table->timestamp('data_timestamp');          // time reported by the market feed
            $table->timestamp('fetched_at');              // time we received/stored it
            $table->string('data_source', 120)->nullable();
            $table->string('market_status', 20)->default('CLOSED');
            $table->boolean('is_live')->default(false);

            $table->index(['symbol', 'data_timestamp']);
            $table->index('data_timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_data_history');
    }
};
