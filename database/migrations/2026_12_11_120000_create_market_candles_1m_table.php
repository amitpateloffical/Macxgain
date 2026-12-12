<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1-minute OHLCV bars from the Upstox live feed (written by feed-worker.mjs).
     * bucket_at is stored in UTC.
     */
    public function up(): void
    {
        Schema::create('market_candles_1m', function (Blueprint $table) {
            $table->id();
            $table->string('instrument_key', 64);
            $table->string('symbol', 64)->index();
            $table->dateTime('bucket_at');
            $table->decimal('open', 14, 4);
            $table->decimal('high', 14, 4);
            $table->decimal('low', 14, 4);
            $table->decimal('close', 14, 4);
            $table->unsignedBigInteger('volume')->default(0);
            $table->timestamps();

            $table->unique(['instrument_key', 'bucket_at']);
            $table->index(['symbol', 'bucket_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_candles_1m');
    }
};
