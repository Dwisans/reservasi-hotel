<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat reschedule (maksimal 1x per booking, PRD.md §2.3.5).
 * `price_difference` boleh negatif bila tanggal baru lebih murah.
 * Sumber: docs/KONTRAK-DATA.md §2.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reschedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->date('old_check_in');
            $table->date('old_check_out');
            $table->date('new_check_in');
            $table->date('new_check_out');
            $table->decimal('price_difference', 12, 2)->default(0);
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reschedules');
    }
};
