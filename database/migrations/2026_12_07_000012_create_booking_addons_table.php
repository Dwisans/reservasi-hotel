<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot add-on yang dipilih saat booking. Harga disalin (`unit_price`)
 * supaya perubahan harga master tidak mengubah tagihan lama.
 * Sumber: docs/KONTRAK-DATA.md §2.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_addons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('addon_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);   // quantity × unit_price
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_addons');
    }
};
