<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Layanan tambahan (Extra Bed, Breakfast, Airport Pickup).
 * Sumber: docs/KONTRAK-DATA.md §2.1 & §6.7.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addons', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->decimal('price', 12, 2);
            // per_night | per_person | fixed — menentukan pengali saat PricingService.
            $table->string('unit_type', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addons');
    }
};
