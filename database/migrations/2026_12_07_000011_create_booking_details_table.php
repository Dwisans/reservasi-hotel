<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian tipe kamar per booking. `quantity` adalah keputusan D-03 (multi-kamar);
 * `room_id` baru diisi saat check-in fisik.
 * Sumber: docs/KONTRAK-DATA.md §2.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('quantity')->default(1);
            // Nullable sampai resepsionis mengalokasikan nomor kamar saat check-in.
            $table->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            // [{"date":"2026-12-01","type":"weekend","price":850000}, ...]
            $table->json('price_per_night');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_details');
    }
};
