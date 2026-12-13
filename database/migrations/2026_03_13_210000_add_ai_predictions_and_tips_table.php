<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'ai_predictions_enabled')) {
                $table->boolean('ai_predictions_enabled')->default(false)->after('status');
            }
        });

        Schema::create('ai_prediction_tips', function (Blueprint $table) {
            $table->id();
            $table->string('underlying', 32); // NIFTY, BANKNIFTY
            $table->string('side', 4); // CE, PE
            $table->decimal('strike', 12, 2);
            $table->date('expiry')->nullable();
            $table->decimal('entry_hint', 12, 2)->nullable();
            $table->decimal('target_hint', 12, 2)->nullable();
            $table->decimal('stop_hint', 12, 2)->nullable();
            $table->string('confidence', 16)->default('Medium'); // High, Medium
            $table->string('title')->nullable();
            $table->text('reason')->nullable();
            $table->decimal('score', 8, 2)->default(0);
            $table->decimal('spot', 12, 2)->nullable();
            $table->json('raw_signal')->nullable();
            $table->string('status', 16)->default('active'); // active, no_trade
            $table->timestamp('generated_at')->nullable();
            $table->date('market_session_date');
            $table->timestamps();

            $table->unique(['underlying', 'market_session_date'], 'ai_tips_underlying_session_unique');
            $table->index(['market_session_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_prediction_tips');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'ai_predictions_enabled')) {
                $table->dropColumn('ai_predictions_enabled');
            }
        });
    }
};
