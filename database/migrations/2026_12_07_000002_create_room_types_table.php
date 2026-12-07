<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipe kamar (Deluxe, Suite, ...) beserta tarif dasar.
 * Sumber: docs/KONTRAK-DATA.md §2.1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            // Slug dipakai route binding: GET /rooms/{roomType:slug}.
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->decimal('base_price', 12, 2);      // Tarif weekday
            $table->decimal('weekend_price', 12, 2);   // Tarif Jumat & Sabtu malam
            $table->unsignedTinyInteger('capacity');
            $table->unsignedSmallInteger('size');      // Luas m²
            $table->string('bed_type', 50);            // Contoh: King, Twin
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};
