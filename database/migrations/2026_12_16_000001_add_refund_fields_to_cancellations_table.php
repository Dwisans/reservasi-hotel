<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan detail pengajuan & pemrosesan pengembalian dana (refund) baik dari pembatalan
 * maupun kelebihan bayar akibat reschedule ke tarif lebih murah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cancellations', function (Blueprint $table): void {
            $table->string('request_type', 30)->default('cancellation')->after('booking_id');
            $table->decimal('refund_amount', 12, 2)->nullable()->after('refund_eligible');
            $table->string('refund_bank', 60)->nullable()->after('refund_status');
            $table->string('refund_account_number', 60)->nullable()->after('refund_bank');
            $table->string('refund_account_name', 100)->nullable()->after('refund_account_number');
            $table->string('refund_reference', 100)->nullable()->after('refund_account_name');
            $table->timestamp('refund_completed_at')->nullable()->after('refund_reference');
        });
    }

    public function down(): void
    {
        Schema::table('cancellations', function (Blueprint $table): void {
            $table->dropColumn([
                'request_type',
                'refund_amount',
                'refund_bank',
                'refund_account_number',
                'refund_account_name',
                'refund_reference',
                'refund_completed_at',
            ]);
        });
    }
};
