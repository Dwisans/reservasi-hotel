<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cancellations', function (Blueprint $table): void {
            $table->string('previous_status', 30)->nullable()->after('booking_id');
            $table->string('status', 20)->default('pending')->after('previous_status');
            $table->text('staff_note')->nullable()->after('reason');
            $table->timestamp('processed_at')->nullable()->after('processed_by');
        });
    }

    public function down(): void
    {
        Schema::table('cancellations', function (Blueprint $table): void {
            $table->dropColumn(['previous_status', 'status', 'staff_note', 'processed_at']);
        });
    }
};
