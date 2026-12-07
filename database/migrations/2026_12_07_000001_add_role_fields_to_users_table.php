<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom staf pada tabel `users` bawaan Laravel.
 * Sumber: docs/KONTRAK-DATA.md §2.5 (phone, role, is_active).
 *
 * `phone` dan `is_active` ditandai [BARU] karena PRD-Backend §2 tidak
 * merinci tabel users, sedangkan PRD-Frontend §4.8/§5.7 membutuhkannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->after('email');
            // Nilai resmi: guest, receptionist, housekeeping, admin (§6.10).
            $table->string('role', 20)->default('guest')->after('phone');
            // Dipakai untuk menonaktifkan akun staf tanpa menghapus riwayat.
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'role', 'is_active']);
        });
    }
};
