<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman pembayaran tamu (route #15–#17).
 * Akses dijaga BookingPolicy@view (hanya pemilik booking / staf).
 */
class PaymentController extends Controller
{
    /** GET /booking/{code}/payment */
    public function show(string $code, PaymentService $payments): View
    {
        $booking = Booking::with(['details.roomType', 'payments'])
            ->where('booking_code', $code)
            ->firstOrFail();

        Gate::authorize('view', $booking);

        $gatewayData = null;
        $gatewayError = null;

        // Online booking pending: siapkan transaksi gateway (selalu segarkan token).
        if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
            try {
                $gatewayData = $payments->createGatewayTransaction($booking);
            } catch (\RuntimeException $e) {
                $gatewayError = $e->getMessage();
            }
        }

        return view('landing.payment.show', [
            'booking' => $booking,
            'payment' => $booking->payments->sortByDesc('id')->first(),
            'expiresAt' => $booking->expires_at,
            'gatewayData' => $gatewayData,
            'gatewayError' => $gatewayError,
        ]);
    }

    /** GET /booking/{code}/success */
    public function success(string $code, PaymentService $payments): View
    {
        $booking = Booking::with(['details.roomType'])->where('booking_code', $code)->firstOrFail();

        Gate::authorize('view', $booking);

        // Saat redirect kembali dari Midtrans (callbacks.finish), verifikasi
        // status transaksi ke Midtrans agar booking terkonfirmasi meskipun
        // webhook belum sampai (mis. ngrok belum dijalankan).
        if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
            $payments->checkAndUpdateGatewayStatus($booking);
            // Muat ulang agar view menampilkan status terbaru (bukan objek lama).
            $booking->refresh()->load('details.roomType');
        }

        return view('landing.payment.success', ['booking' => $booking]);
    }
}
