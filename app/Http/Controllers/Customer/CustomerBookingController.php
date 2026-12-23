<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\RoomUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CancellationRequest;
use App\Http\Requests\Customer\RescheduleRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Dasbor tamu: daftar & detail reservasi, reschedule, pembatalan,
 * serta unduhan E-Voucher / Invoice (route #18–#25).
 *
 * Kepemilikan booking selalu dicek BookingPolicy lewat Gate::authorize('view').
 */
class CustomerBookingController extends Controller
{
    /** Status yang boleh difilter pada daftar reservasi (KONTRAK-DATA §6.1). */
    private const FILTERABLE_STATUSES = [
        Booking::STATUS_PENDING_PAYMENT,
        Booking::STATUS_WAITING_VERIFICATION,
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_CHECKED_IN,
        Booking::STATUS_CHECKED_OUT,
        Booking::STATUS_CANCELLATION_REQUESTED,
        Booking::STATUS_CANCELLED,
        Booking::STATUS_EXPIRED,
        Booking::STATUS_NO_SHOW,
    ];

    /** GET /my/bookings */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $bookings = Booking::query()
            ->with(['details.roomType.images', 'details.room', 'cancellation', 'payments'])
            ->where('user_id', $request->user()->id)
            // Filter tak dikenal diabaikan agar URL sembarang tidak error.
            ->when(in_array($status, self::FILTERABLE_STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('landing.customer.bookings', [
            'bookings' => $bookings,
            'status' => $status,
        ]);
    }

    /** GET /my/bookings/{code} */
    public function show(string $code, PaymentService $payments, BookingService $bookings): View
    {
        $booking = $this->findBooking($code, [
            'details.roomType.images', 'details.room', 'addons.addon', 'payments', 'statusLogs',
            'review', 'reschedules', 'cancellation',
        ]);

        Gate::authorize('view', $booking);

        if ($booking->status === Booking::STATUS_PENDING_PAYMENT
            && $booking->payments->where('payment_type', Payment::TYPE_GATEWAY)->where('status', Payment::STATUS_PENDING)->isNotEmpty()) {
            $payments->checkAndUpdateGatewayStatus($booking);
            $booking = $this->findBooking($code, [
                'details.roomType.images', 'details.room', 'addons.addon', 'payments', 'statusLogs',
                'review', 'reschedules', 'cancellation',
            ]);
        }

        $rescheduleDeadline = $this->rescheduleDeadline($booking);
        $totalPaid = $bookings->paidAmount($booking);
        $cancellation = $booking->cancellation;

        $refundedAmount = $cancellation?->refund_status === 'done'
            ? ((float) ($cancellation->refund_amount ?? 0) > 0
                ? (float) $cancellation->refund_amount
                : ($booking->status === Booking::STATUS_CANCELLED
                    ? $totalPaid
                    : max(0.0, round($totalPaid - (float) $booking->total_amount, 2))))
            : 0.0;
        $netPaid = max(0.0, round($totalPaid - $refundedAmount, 2));

        $overpaidAmount = in_array($booking->status, [
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN,
            Booking::STATUS_CHECKED_OUT,
        ], true) ? max(0.0, round($netPaid - (float) $booking->total_amount, 2)) : 0.0;

        $refundEligibleOnCancel = $totalPaid > 0 && now()->lte($rescheduleDeadline);
        $canRequestRefund = ($overpaidAmount > 0 && $cancellation?->refund_status !== 'done')
            || ($booking->status === Booking::STATUS_CANCELLED
                && $totalPaid > 0
                && $cancellation?->refund_status !== 'done');

        return view('landing.customer.booking-detail', [
            'booking' => $booking,
            'totalPaid' => $totalPaid,
            'refundedAmount' => $refundedAmount,
            'netPaid' => $netPaid,
            'overpaidAmount' => $overpaidAmount,
            'refundEligibleOnCancel' => $refundEligibleOnCancel,
            'canRequestRefund' => $canRequestRefund,
            'canReschedule' => $this->canReschedule($booking),
            'canCancel' => in_array($booking->status, [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
                Booking::STATUS_CONFIRMED,
            ], true),
            'canReview' => $booking->status === Booking::STATUS_CHECKED_OUT && $booking->review === null,
            'rescheduleDeadline' => $rescheduleDeadline,
        ]);
    }

    /** GET /my/bookings/{code}/reschedule */
    public function rescheduleForm(
        Request $request,
        string $code,
        AvailabilityService $availability,
        BookingService $bookings
    ): View|RedirectResponse {
        $booking = $this->findBooking($code, ['details.roomType', 'details.room', 'payments', 'addons.addon']);

        Gate::authorize('view', $booking);

        if (! $this->canReschedule($booking)) {
            return redirect()
                ->route('my.bookings.show', $booking->booking_code)
                ->with('error', 'Reschedule sudah tidak tersedia untuk booking ini.');
        }

        $detail = $booking->details->firstOrFail();
        $roomType = $detail->roomType;

        // Ketersediaan tanggal baru hanya dihitung bila tamu sudah memilih tanggal.
        $newIn = $request->query('new_check_in_date');
        $newOut = $request->query('new_check_out_date');
        $availableUnits = null;

        if (is_string($newIn) && is_string($newOut) && $newIn < $newOut) {
            $availableUnits = $availability->checkAvailability(
                $roomType->id,
                $newIn,
                $newOut,
                $booking->id
            );
        }

        return view('landing.customer.reschedule', [
            'booking' => $booking,
            'roomType' => $roomType,
            'totalPaid' => $bookings->paidAmount($booking),
            'currentRoomId' => $detail->room_id,
            'currentRoomNumber' => $detail->room?->room_number,
            'rooms' => max(1, (int) $detail->quantity),
            'rescheduleDeadline' => $this->rescheduleDeadline($booking),
            'availableUnits' => $availableUnits,
            'newCheckIn' => $newIn,
            'newCheckOut' => $newOut,
        ]);
    }

    /** POST /my/bookings/{code}/reschedule */
    public function reschedule(
        RescheduleRequest $request,
        string $code,
        BookingService $bookings
    ): RedirectResponse {
        $booking = $this->findBooking($code);

        Gate::authorize('view', $booking);

        $data = $request->validated();

        try {
            $bookings->processReschedule(
                $booking,
                $data['new_check_in_date'],
                $data['new_check_out_date'],
                $request->user()->id,
                isset($data['new_room_id']) ? (int) $data['new_room_id'] : null
            );
        } catch (RoomUnavailableException $e) {
            return back()->withInput()->with('error', $e->getMessage() ?: 'Kamar pada tanggal baru tidak tersedia. Silakan pilih tanggal lain.');
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('my.bookings.show', $booking->booking_code)
            ->with('success', 'Jadwal menginap berhasil diubah. Silakan cek rincian terbaru.');
    }

    /** POST /my/bookings/{code}/cancel */
    public function cancel(
        CancellationRequest $request,
        string $code,
        BookingService $bookings
    ): RedirectResponse {
        $booking = $this->findBooking($code);

        Gate::authorize('view', $booking);

        $validated = $request->validated();

        try {
            $bookings->requestCancellation(
                $booking,
                $validated['reason'],
                $request->user()->id,
                $validated
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('my.bookings.show', $booking->booking_code)
            ->with('success', 'Pengajuan pembatalan dikirim dan menunggu konfirmasi resepsionis.');
    }

    /** POST /my/bookings/{code}/refund */
    public function requestRefund(
        Request $request,
        string $code,
        BookingService $bookings
    ): RedirectResponse {
        $booking = $this->findBooking($code, ['payments', 'cancellation']);

        Gate::authorize('view', $booking);

        $data = $request->validate([
            'refund_bank' => ['required', 'string', 'max:60'],
            'refund_account_number' => ['required', 'string', 'max:60'],
            'refund_account_name' => ['required', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'refund_bank.required' => 'Pilih atau isi nama bank / e-wallet tujuan.',
            'refund_account_number.required' => 'Nomor rekening / e-wallet wajib diisi.',
            'refund_account_name.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        try {
            $bookings->requestRefund($booking, $data, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('my.bookings.show', $booking->booking_code)
            ->with('success', 'Pengajuan pengembalian dana berhasil dikirim. Tim resepsionis akan memproses transfer ke rekening Anda.');
    }

    /** GET /my/bookings/{code}/invoice — Invoice PDF. */
    public function invoice(string $code): Response|RedirectResponse
    {
        $booking = $this->findBooking($code, [
            'details.roomType', 'addons.addon', 'extraCharges', 'payments',
        ]);

        Gate::authorize('view', $booking);

        if (! $this->isPaidStatus($booking)) {
            return redirect()
                ->route('my.bookings.show', $booking->booking_code)
                ->with('error', 'Invoice tersedia setelah booking terkonfirmasi.');
        }

        return Pdf::loadView('pdf.invoice', ['booking' => $booking])
            ->setPaper('a4')
            ->download('invoice-'.$booking->booking_code.'.pdf');
    }

    /** @param array<int, string> $relations */
    private function findBooking(string $code, array $relations = []): Booking
    {
        return Booking::with($relations)
            ->where('booking_code', $code)
            ->firstOrFail();
    }

    /** Booking terkonfirmasi/menginap/selesai dianggap sudah dibayar. */
    private function isPaidStatus(Booking $booking): bool
    {
        return in_array($booking->status, [
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN,
            Booking::STATUS_CHECKED_OUT,
        ], true);
    }

    /** Reschedule: status confirmed, belum pernah reschedule, masih >= H-3. */
    private function canReschedule(Booking $booking): bool
    {
        if ($booking->status !== Booking::STATUS_CONFIRMED || (int) $booking->reschedule_count >= 1) {
            return false;
        }

        return now()->lte($this->rescheduleDeadline($booking));
    }

    private function rescheduleDeadline(Booking $booking): Carbon
    {
        $minHours = (int) config('booking.reschedule_min_hours', 72);

        return $booking->check_in_date->copy()->startOfDay()->subHours($minHours);
    }
}
