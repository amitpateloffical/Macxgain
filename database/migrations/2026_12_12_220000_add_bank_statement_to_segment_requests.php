<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('segment_requests', function (Blueprint $table) {
            $table->string('bank_statement_path')->nullable()->after('reject_reason');
            $table->string('bank_statement_name', 255)->nullable()->after('bank_statement_path');
        });
    }

    public function down(): void
    {
        Schema::table('segment_requests', function (Blueprint $table) {
            $table->dropColumn(['bank_statement_path', 'bank_statement_name']);
        });
    }
};
