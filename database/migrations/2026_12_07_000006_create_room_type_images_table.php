<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Galeri foto per tipe kamar. Sumber: docs/KONTRAK-DATA.md §2.1. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_type_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            // Path relatif di storage/app/public.
            $table->string('image_path', 255);
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_type_images');
    }
};
