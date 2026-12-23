<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\PaymentVerificationRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Verifikasi pembayaran manual/cash/offline dan riwayat gateway (route #36–#37, PRD-Frontend.md §5.5).
 * - TYPE_MANUAL (cash/EDC/transfer walk-in): perlu verifikasi staf (approve/reject).
 * - TYPE_GATEWAY (Midtrans): dikonfirmasi otomatis via webhook, hanya ditampilkan sebagai riwayat.
 */
class PaymentVerificationController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private BookingService $bookings,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->input('status');

        $payments = Payment::with([
            'booking.details.roomType',
            'booking.details.room',
            'booking.addons.addon',
            'booking.extraCharges',
            'booking.reschedules',
            'booking.cancellation',
        ])
            ->whereIn('payment_type', [Payment::TYPE_MANUAL, Payment::TYPE_GATEWAY])
            ->when($status === Payment::STATUS_REJECTED, fn ($query) => $query->whereIn('status', [Payment::STATUS_REJECTED, Payment::STATUS_FAILED]))
            ->when(in_array($status, [Payment::STATUS_PENDING, Payment::STATUS_SUCCESS], true),
                fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.receptionist.payments', [
            'payments' => $payments,
            'status' => $status,
        ]);
    }

    /**
     * Sajikan bukti transfer dari disk privat (bukan `public`), hanya untuk staf.
     */
    public function proof(Payment $payment)
    {
        if (blank($payment->proof_file) || ! Storage::disk('local')->exists($payment->proof_file)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($payment->proof_file);
    }

    public function verify(PaymentVerificationRequest $request, Payment $payment): RedirectResponse
    {
        try {
            $this->payments->verifyManualPayment(
                $payment,
                (string) $request->input('decision'),
                $request->input('notes')
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $request->input('decision') === 'approve'
            ? 'Pembayaran disetujui; booking dikonfirmasi.'
            : 'Pembayaran ditolak; booking kembali menunggu pembayaran.';

        return back()->with('success', $message);
    }

    /** Sinkronkan status pembayaran gateway dari Midtrans Status API atau status booking. */
    public function sync(Payment $payment): RedirectResponse
    {
        if ($payment->payment_type !== Payment::TYPE_GATEWAY || $payment->status !== Payment::STATUS_PENDING) {
            return back()->with('error', 'Hanya pembayaran gateway berstatus menunggu yang dapat disinkronkan.');
        }

        $booking = $payment->booking;

        if ($booking === null) {
            return back()->with('error', 'Data booking untuk pembayaran ini tidak ditemukan.');
        }

        // Selaraskan jika booking sudah terlanjur berstatus final namun baris payment tertinggal pending.
        if (in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true)) {
            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'notes' => 'Disinkronkan: booking sudah '.$booking->status.'.',
            ]);

            return back()->with('success', 'Status pembayaran disinkronkan menjadi gagal karena booking sudah berakhir.');
        }

        if (in_array($booking->status, [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT], true)
            && $booking->payments()->where('status', Payment::STATUS_SUCCESS)->exists()) {
            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'notes' => 'Disinkronkan: booking sudah dibayar melalui transaksi lain.',
            ]);

            return back()->with('success', 'Status pembayaran disinkronkan dengan transaksi sukses yang sudah ada.');
        }

        $confirmed = $this->payments->checkAndUpdateGatewayStatus($booking);
        $payment->refresh();

        if ($confirmed || $payment->status === Payment::STATUS_SUCCESS) {
            return back()->with('success', 'Pembayaran gateway berhasil diverifikasi dan booking dikonfirmasi.');
        }

        $booking->refresh();

        if ($booking->status === Booking::STATUS_PENDING_PAYMENT && $booking->expires_at?->isPast()) {
            $this->bookings->expirePendingBookings();
            $payment->refresh();
        }

        if ($payment->status === Payment::STATUS_FAILED) {
            return back()->with('success', 'Transaksi gateway tercatat gagal/kedaluwarsa.');
        }

        return back()->with('error', 'Status di Midtrans masih menunggu atau Status API tidak dapat diakses.');
    }
}
