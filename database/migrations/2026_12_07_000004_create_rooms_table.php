<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit kamar fisik (101, 102, ...). Status di sini adalah kondisi fisik kamar,
 * bukan status reservasi. Sumber: docs/KONTRAK-DATA.md §2.1 & §6.3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            // restrictOnDelete: kamar tidak boleh dihapus jika sudah dipakai booking.
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->string('room_number', 10)->unique();
            $table->unsignedTinyInteger('floor');
            // available | occupied | dirty | cleaning | maintenance
            $table->string('status', 20)->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Mempercepat filter papan housekeeping & tape chart per tipe.
            $table->index(['room_type_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
