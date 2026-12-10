<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segment_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('segment', 32); // EQUITY, FNO, COMMODITY, CURRENCY
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->string('reject_reason', 255)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'segment']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('segment_requests');
    }
};
