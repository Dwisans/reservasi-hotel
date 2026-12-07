<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biaya tambahan saat check-out (minibar, kerusakan, late check-out).
 * Sumber: docs/KONTRAK-DATA.md §2.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extra_charges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('description', 150);
            $table->decimal('amount', 12, 2);
            // Wajib: setiap biaya tambahan dicatat oleh staf yang bertugas.
            $table->foreignId('added_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extra_charges');
    }
};
