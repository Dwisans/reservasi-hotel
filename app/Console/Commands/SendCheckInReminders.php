<?php

namespace App\Console\Commands;

use App\Jobs\SendPaymentReminderJob;
use App\Models\Booking;
use Illuminate\Console\Command;

/**
 * Kirim pengingat WhatsApp H-1 ke tamu yang check-in besok.
 * Dijadwalkan setiap hari 09.00 (PRD-Backend.md §5.2).
 */
class SendCheckInReminders extends Command
{
    protected $signature = 'booking:reminder-h1';

    protected $description = 'Kirim pengingat WhatsApp ke tamu yang check-in besok';

    public function handle(): int
    {
        $bookings = Booking::query()
            ->where('status', Booking::STATUS_CONFIRMED)
            ->whereDate('check_in_date', now()->addDay()->toDateString())
            ->get(['id']);

        foreach ($bookings as $booking) {
            SendPaymentReminderJob::dispatch($booking->id);
        }

        $this->info($bookings->count().' pengingat check-in dijadwalkan.');

        return self::SUCCESS;
    }
}
