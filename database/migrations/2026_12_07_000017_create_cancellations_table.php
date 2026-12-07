<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan pembatalan. `refund_eligible` dihitung saat pembatalan:
 * true hanya jika dilakukan >= H-3 (PRD.md §2.3.5).
 * Sumber: docs/KONTRAK-DATA.md §2.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cancellations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->text('reason');
            $table->boolean('refund_eligible')->default(false);
            $table->string('refund_status', 20)->nullable();  // pending|done|rejected
            // Diisi saat admin memproses refund; null = belum diproses.
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cancellations');
    }
};
