<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_trading_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_trading_orders', 'placed_by')) {
                $table->string('placed_by', 16)->default('user')->after('notes');
                $table->index('placed_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_trading_orders', function (Blueprint $table) {
            if (Schema::hasColumn('ai_trading_orders', 'placed_by')) {
                $table->dropIndex(['placed_by']);
                $table->dropColumn('placed_by');
            }
        });
    }
};
