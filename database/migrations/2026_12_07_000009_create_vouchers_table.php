<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kode promo/diskon. Sumber: docs/KONTRAK-DATA.md §2.3 & §6.6. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();   // Disimpan huruf besar
            $table->string('type', 10);             // fixed | percent
            $table->decimal('value', 12, 2);        // Nominal atau persen
            $table->decimal('min_spend', 12, 2)->default(0);
            // null = tanpa batas; hanya relevan untuk tipe percent.
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('quota')->nullable(); // null = tanpa batas
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
