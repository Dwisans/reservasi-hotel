<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan token Snap per pembayaran gateway.
 *
 * Midtrans menolak `order_id` yang dibuat dua kali, sedangkan halaman pembayaran
 * bisa dibuka berulang. Token disimpan agar bisa dipakai ulang tanpa memanggil
 * Snap lagi. `snap_order_id` menyimpan order_id yang benar-benar dikirim
 * (bisa memakai sufiks bila order_id dasar sudah terpakai).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('snap_token', 100)->nullable()->after('status');
            $table->string('snap_order_id', 100)->nullable()->after('snap_token');
            $table->string('snap_redirect_url', 255)->nullable()->after('snap_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['snap_token', 'snap_order_id', 'snap_redirect_url']);
        });
    }
};
