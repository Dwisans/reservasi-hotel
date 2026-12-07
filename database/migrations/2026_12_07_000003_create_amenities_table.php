<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fasilitas kamar (AC, TV, Water Heater, ...). Sumber: docs/KONTRAK-DATA.md §2.1. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            // Kelas ikon (mis. "bi bi-snow"); nullable karena ikon opsional.
            $table->string('icon', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenities');
    }
};
