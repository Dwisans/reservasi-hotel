<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManualPaymentRequest;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Halaman pembayaran tamu (route #15–#17).
 * Akses dijaga BookingPolicy@view (hanya pemilik booking / staf).
 */
class PaymentController extends Controller
{
    /** GET /booking/{code}/payment */
    public function show(string $code): View
    {
        $booking = Booking::with(['details.roomType', 'payments'])
            ->where('booking_code', $code)
            ->firstOrFail();

        Gate::authorize('view', $booking);

        return view('landing.payment.show', [
            'booking' => $booking,
            'payment' => $booking->payments->sortByDesc('id')->first(),
            'expiresAt' => $booking->expires_at,
        ]);
    }

    /** POST /booking/{code}/payment — unggah bukti transfer manual. */
    public function uploadManual(
        ManualPaymentRequest $request,
        string $code,
        PaymentService $payments
    ): RedirectResponse {
        $booking = Booking::where('booking_code', $code)->firstOrFail();

        Gate::authorize('view', $booking);

        try {
            $payments->submitManualPayment(
                $booking,
                $request->file('proof_file'),
                $request->safe()->only(['sender_name', 'sender_bank'])
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['proof_file' => $e->getMessage()]);
        }

        return back()->with('success', 'Bukti pembayaran diterima. Kami akan memverifikasi dalam 1×24 jam.');
    }

    /** GET /booking/{code}/success */
    public function success(string $code): View
    {
        $booking = Booking::with(['details.roomType'])->where('booking_code', $code)->firstOrFail();

        Gate::authorize('view', $booking);

        return view('landing.payment.success', ['booking' => $booking]);
    }
}
