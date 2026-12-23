<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

/**
 * Menutup booking confirmed yang tidak pernah check-in hingga melewati batas
 * waktu check-out sebagai No-Show (kamar tetap tersedia, pembayaran hangus).
 */
class MarkNoShowBookings extends Command
{
    protected $signature = 'booking:mark-no-shows';

    protected $description = 'Tandai booking confirmed yang melewati batas check-out tanpa check-in sebagai No-Show';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->markOverdueNoShows();

        $this->info("{$count} booking ditandai No-Show.");

        return self::SUCCESS;
    }
}
