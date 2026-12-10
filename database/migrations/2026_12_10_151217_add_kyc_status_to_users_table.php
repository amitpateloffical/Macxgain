<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'kyc_status')) {
                $table->enum('kyc_status', ['not_submitted', 'pending', 'approved', 'rejected'])
                    ->default('not_submitted')
                    ->after('pan_card_image');
            }
            if (!Schema::hasColumn('users', 'kyc_reject_reason')) {
                $table->text('kyc_reject_reason')->nullable()->after('kyc_status');
            }
            if (!Schema::hasColumn('users', 'kyc_verified_at')) {
                $table->timestamp('kyc_verified_at')->nullable()->after('kyc_reject_reason');
            }
            if (!Schema::hasColumn('users', 'kyc_verified_by')) {
                $table->unsignedBigInteger('kyc_verified_by')->nullable()->after('kyc_verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kyc_status', 'kyc_reject_reason', 'kyc_verified_at', 'kyc_verified_by']);
        });
    }
};
