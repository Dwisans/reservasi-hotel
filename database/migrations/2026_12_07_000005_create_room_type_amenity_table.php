<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pivot many-to-many tipe kamar ↔ fasilitas. Sumber: docs/KONTRAK-DATA.md §2.1. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_type_amenity', function (Blueprint $table): void {
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->primary(['room_type_id', 'amenity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_type_amenity');
    }
};
