<?php

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Pengingat WhatsApp H-1 untuk tamu yang check-in besok (PRD-Backend.md §5.2). */
class SendPaymentReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public function __construct(public int $bookingId) {}

    public function handle(): void
    {
        $booking = Booking::with('details.roomType')->find($this->bookingId);

        if ($booking === null || $booking->status !== Booking::STATUS_CONFIRMED) {
            return;
        }

        $roomType = $booking->details->first()?->roomType?->name ?? 'kamar';

        $message = "Halo {$booking->customer_name}, pengingat check-in besok "
            ."{$booking->check_in_date->translatedFormat('d F Y')} pukul 14.00 "
            ."untuk booking {$booking->booking_code} ({$roomType}). "
            ."Mohon bawa identitas asli. Terima kasih — Hotel Nusantara.";

        SendWhatsAppNotificationJob::dispatch($booking->customer_phone, $message);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal mengirim pengingat booking #'.$this->bookingId.': '.$exception->getMessage());
    }
}
