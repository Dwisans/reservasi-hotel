<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Cancellation;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Penanganan pengajuan pembatalan oleh resepsionis / admin.
 */
class CancellationController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $status = $request->input('status', Cancellation::STATUS_PENDING);
        $allowed = ['all', 'refund_pending', Cancellation::STATUS_PENDING, Cancellation::STATUS_APPROVED, Cancellation::STATUS_REJECTED];

        if (! in_array($status, $allowed, true)) {
            $status = Cancellation::STATUS_PENDING;
        }

        $cancellations = Cancellation::query()
            ->with(['booking.details.roomType', 'booking.details.room', 'booking.payments', 'processedBy'])
            ->when($status === 'refund_pending', function ($query) {
                $query->where('status', Cancellation::STATUS_APPROVED)
                    ->where('refund_eligible', true)
                    ->where('refund_status', 'pending');
            })
            ->when(! in_array($status, ['all', 'refund_pending'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingCount = Cancellation::where('status', Cancellation::STATUS_PENDING)->count();
        $refundPendingCount = Cancellation::where('status', Cancellation::STATUS_APPROVED)
            ->where('refund_eligible', true)
            ->where('refund_status', 'pending')
            ->count();

        return view('admin.receptionist.cancellations', [
            'cancellations' => $cancellations,
            'status' => $status,
            'pendingCount' => $pendingCount,
            'refundPendingCount' => $refundPendingCount,
        ]);
    }

    public function approve(Request $request, string $code): RedirectResponse
    {
        $data = $request->validate([
            'staff_note' => ['nullable', 'string', 'max:500'],
            'mark_refund_done' => ['nullable', 'boolean'],
            'refund_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $booking = Booking::where('booking_code', $code)->firstOrFail();

        try {
            $this->bookings->approveCancellation(
                $booking,
                (int) $request->user()->id,
                $data['staff_note'] ?? null,
                (bool) ($data['mark_refund_done'] ?? false),
                $data['refund_reference'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembatalan booking '.$booking->booking_code.' disetujui dan kamar telah dilepas.');
    }

    public function reject(Request $request, string $code): RedirectResponse
    {
        $data = $request->validate([
            'staff_note' => ['required', 'string', 'max:500'],
        ], [
            'staff_note.required' => 'Catatan alasan penolakan wajib diisi.',
        ]);

        $booking = Booking::where('booking_code', $code)->firstOrFail();

        try {
            $this->bookings->rejectCancellation(
                $booking,
                (int) $request->user()->id,
                $data['staff_note']
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan pembatalan '.$booking->booking_code.' ditolak dan booking dipulihkan.');
    }

    public function completeRefund(Request $request, Cancellation $cancellation): RedirectResponse
    {
        $data = $request->validate([
            'refund_reference' => ['nullable', 'string', 'max:100'],
            'staff_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->bookings->completeRefund(
                $cancellation,
                (int) $request->user()->id,
                $data['refund_reference'] ?? null,
                $data['staff_note'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengembalian dana untuk booking '.($cancellation->booking?->booking_code ?? '').' ditandai selesai.');
    }
}
