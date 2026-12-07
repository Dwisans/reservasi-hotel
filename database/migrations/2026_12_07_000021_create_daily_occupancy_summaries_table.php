<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agregasi harian untuk laporan & grafik dashboard.
 * Diisi oleh command `report:daily-summary` (PRD-Backend §5.2).
 * Sumber: docs/KONTRAK-DATA.md §2.4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_occupancy_summaries', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();   // Satu baris per hari
            $table->unsignedSmallInteger('rooms_sold');
            $table->unsignedSmallInteger('rooms_available');
            $table->decimal('occupancy_rate', 5, 2);   // Persen, mis. 78.50
            $table->decimal('revenue', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_occupancy_summaries');
    }
};
