<?php

namespace App\Jobs;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kirim E-Voucher PDF setelah pembayaran terkonfirmasi (PRD.md §2.4).
 * Dijalankan di queue agar kegagalan email tidak membatalkan transaksi.
 */
class SendBookingVoucherJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(public int $bookingId) {}

    public function handle(): void
    {
        $booking = Booking::with(['details.roomType', 'details.room', 'addons.addon', 'extraCharges', 'payments'])->find($this->bookingId);

        if ($booking === null || blank($booking->customer_email)) {
            return;
        }

        // Hanya booking yang sudah dibayar yang mendapat invoice konfirmasi.
        if (! in_array($booking->status, [
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN,
            Booking::STATUS_CHECKED_OUT,
        ], true)) {
            return;
        }

        $pdf = Pdf::loadView('pdf.invoice', ['booking' => $booking])
            ->setPaper('a4')
            ->output();

        $bookingCode = $booking->booking_code;

        Mail::raw(
            "Halo {$booking->customer_name},\n\n"
            ."Terima kasih telah memesan di The Manuk.\n"
            ."Invoice reservasi {$bookingCode} terlampir pada email ini.\n"
            ."Check-in {$booking->check_in_date->translatedFormat('d F Y')} (14.00), "
            ."check-out {$booking->check_out_date->translatedFormat('d F Y')} (12.00).\n\n"
            ."Sampai jumpa!",
            function (Message $message) use ($booking, $pdf, $bookingCode) {
                $message->to($booking->customer_email)
                    ->subject('Invoice Reservasi '.$bookingCode)
                    ->attachData($pdf, 'invoice-'.$bookingCode.'.pdf', ['mime' => 'application/pdf']);
            }
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal mengirim invoice booking #'.$this->bookingId.': '.$exception->getMessage());
    }
}
