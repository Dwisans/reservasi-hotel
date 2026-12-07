<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

/**
 * Menandai booking pending_payment yang melewati expires_at sebagai expired.
 * Dijadwalkan setiap 5 menit (PRD-Backend.md §5.2).
 */
class ExpirePendingBookings extends Command
{
    protected $signature = 'booking:auto-expire';

    protected $description = 'Kedaluwarsakan booking pending_payment yang melewati batas bayar';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expirePendingBookings();

        $this->info("{$count} booking ditandai expired.");

        return self::SUCCESS;
    }
}
