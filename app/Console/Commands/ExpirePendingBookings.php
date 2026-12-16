<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Console\Command;

/**
 * Menandai booking pending_payment yang melewati expires_at sebagai expired,
 * setelah memverifikasi ke Midtrans agar booking yang sebenarnya sudah lunas
 * tidak ter-expire saat webhook tertunda. Dijadwalkan setiap 5 menit.
 */
class ExpirePendingBookings extends Command
{
    protected $signature = 'booking:auto-expire';

    protected $description = 'Kedaluwarsakan booking pending_payment yang melewati batas bayar';

    public function handle(BookingService $bookings, PaymentService $payments): int
    {
        $confirmed = 0;

        Booking::query()
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->whereHas('payments', fn ($q) => $q
                ->where('payment_type', Payment::TYPE_GATEWAY)
                ->where('status', Payment::STATUS_PENDING))
            ->chunkById(50, function ($staleBookings) use ($payments, &$confirmed) {
                foreach ($staleBookings as $booking) {
                    if ($payments->checkAndUpdateGatewayStatus($booking)) {
                        $confirmed++;
                    }
                }
            });

        $count = $bookings->expirePendingBookings();

        $this->info("{$confirmed} booking dikonfirmasi via Midtrans, {$count} booking ditandai expired.");

        return self::SUCCESS;
    }
}
