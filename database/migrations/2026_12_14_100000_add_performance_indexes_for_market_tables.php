<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('option_chains', function (Blueprint $table) {
            if (!$this->indexExists('option_chains', 'oc_symbol_expiry_ts_idx')) {
                $table->index(['symbol', 'expiry_date', 'data_timestamp'], 'oc_symbol_expiry_ts_idx');
            }
            if (!$this->indexExists('option_chains', 'oc_symbol_expiry_strike_idx')) {
                $table->index(['symbol', 'expiry_date', 'strike_price'], 'oc_symbol_expiry_strike_idx');
            }
        });

        Schema::table('market_data', function (Blueprint $table) {
            if (!$this->indexExists('market_data', 'market_data_updated_at_index')) {
                $table->index('updated_at', 'market_data_updated_at_index');
            }
            if (!$this->indexExists('market_data', 'market_data_market_status_updated_at_index')) {
                $table->index(['market_status', 'updated_at'], 'market_data_market_status_updated_at_index');
            }
        });

        Schema::table('market_data_history', function (Blueprint $table) {
            // history has fetched_at (no created_at)
            if (!$this->indexExists('market_data_history', 'mdh_symbol_fetched_at_index')) {
                $table->index(['symbol', 'fetched_at'], 'mdh_symbol_fetched_at_index');
            }
        });

        if (Schema::hasTable('ai_prediction_tips')
            && !$this->indexExists('ai_prediction_tips', 'ai_tips_session_underlying_index')) {
            Schema::table('ai_prediction_tips', function (Blueprint $table) {
                $table->index(['market_session_date', 'underlying'], 'ai_tips_session_underlying_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('option_chains', function (Blueprint $table) {
            if ($this->indexExists('option_chains', 'oc_symbol_expiry_ts_idx')) {
                $table->dropIndex('oc_symbol_expiry_ts_idx');
            }
            if ($this->indexExists('option_chains', 'oc_symbol_expiry_strike_idx')) {
                $table->dropIndex('oc_symbol_expiry_strike_idx');
            }
        });

        Schema::table('market_data', function (Blueprint $table) {
            if ($this->indexExists('market_data', 'market_data_updated_at_index')) {
                $table->dropIndex('market_data_updated_at_index');
            }
            if ($this->indexExists('market_data', 'market_data_market_status_updated_at_index')) {
                $table->dropIndex('market_data_market_status_updated_at_index');
            }
        });

        Schema::table('market_data_history', function (Blueprint $table) {
            if ($this->indexExists('market_data_history', 'mdh_symbol_fetched_at_index')) {
                $table->dropIndex('mdh_symbol_fetched_at_index');
            }
        });

        if (Schema::hasTable('ai_prediction_tips')
            && $this->indexExists('ai_prediction_tips', 'ai_tips_session_underlying_index')) {
            Schema::table('ai_prediction_tips', function (Blueprint $table) {
                $table->dropIndex('ai_tips_session_underlying_index');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = Schema::getConnection()->getDatabaseName();
        $rows = Schema::getConnection()->select(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$database, $table, $indexName]
        );

        return !empty($rows);
    }
};
