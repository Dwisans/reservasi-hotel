<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservasi utama. Menyimpan snapshot data tamu agar walk-in (user_id null)
 * tetap lengkap, serta seluruh nominal hasil PricingService.
 * Sumber: docs/KONTRAK-DATA.md §2.2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_code', 20)->unique();          // BK-YYYYMMDD-XXXX
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_email', 150);
            $table->string('customer_phone', 20);
            $table->string('identity_type', 10)->nullable();        // ktp | passport
            $table->string('identity_number', 50)->nullable();
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->unsignedSmallInteger('total_nights');
            $table->unsignedTinyInteger('adults');
            $table->unsignedTinyInteger('children')->default(0);
            $table->string('status', 30)->default('pending_payment');      // §6.1
            $table->string('payment_status', 30)->default('unpaid');       // §6.2
            $table->string('payment_scheme', 10)->default('full');         // full | dp_50
            $table->decimal('subtotal', 12, 2);
            $table->decimal('addon_total', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('dp_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2)->default(0);
            $table->unsignedTinyInteger('reschedule_count')->default(0);   // maks 1
            $table->dateTime('expires_at')->nullable();                    // created_at + 2 jam
            $table->text('notes')->nullable();
            $table->timestamps();

            // Dipakai AvailabilityService untuk cek irisan tanggal (PRD-Backend §3.1).
            $table->index(['check_in_date', 'check_out_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
