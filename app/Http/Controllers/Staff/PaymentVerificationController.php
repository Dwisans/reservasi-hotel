<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\PaymentVerificationRequest;
use App\Models\Payment;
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
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        $status = $request->input('status');

        $payments = Payment::with('booking')
            ->whereIn('payment_type', [Payment::TYPE_MANUAL, Payment::TYPE_GATEWAY])
            ->when(in_array($status, [Payment::STATUS_PENDING, Payment::STATUS_SUCCESS, Payment::STATUS_REJECTED], true),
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
}
