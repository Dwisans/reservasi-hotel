<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran booking: gateway (Midtrans/Xendit) atau manual (transfer/tunai/EDC).
 * `transaction_id` unik untuk idempotensi webhook.
 * Sumber: docs/KONTRAK-DATA.md §2.2 & §6.4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('transaction_id', 100)->nullable()->unique();
            $table->string('payment_type', 10);     // gateway | manual
            $table->string('payment_method', 20);   // va|qris|ewallet|transfer|cash|edc
            $table->decimal('amount', 12, 2);
            $table->string('proof_file', 255)->nullable();   // Path storage privat
            $table->string('status', 20)->default('pending'); // pending|success|failed|rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('notes')->nullable();      // Alasan penolakan
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
