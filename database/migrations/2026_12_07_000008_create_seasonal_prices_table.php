<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tarif high season per tipe kamar. Prioritas tertinggi dalam PricingService.
 * Sumber: docs/KONTRAK-DATA.md §2.3, PRD.md §2.3.3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasonal_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('price', 12, 2);
            // Menentukan pemenang jika dua periode beririsan (nilai lebih besar menang).
            $table->unsignedTinyInteger('priority')->default(0);
            $table->timestamps();

            $table->index(['room_type_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_prices');
    }
};
