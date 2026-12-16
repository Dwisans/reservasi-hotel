<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mengizinkan ulasan dummy maupun ulasan pengunjung publik (tanpa harus terikat booking_id / user_id),
 * sambil tetap menjaga booking_id unik jika terhubung ke reservasi check-out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropForeign(['booking_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->unsignedBigInteger('booking_id')->nullable()->change();
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('guest_name', 100)->nullable()->after('user_id');
            $table->string('stay_info', 100)->nullable()->after('guest_name');

            $table->foreign('booking_id')->references('id')->on('bookings')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropForeign(['booking_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['guest_name', 'stay_info']);
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->foreign('booking_id')->references('id')->on('bookings')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }
};
