<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\RoomUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CancellationRequest;
use App\Http\Requests\Customer\RescheduleRequest;
use App\Models\Booking;
use App\Services\AvailabilityService;
use App\Services\BookingService;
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
        Booking::STATUS_CANCELLED,
        Booking::STATUS_EXPIRED,
    ];

    /** GET /my/bookings */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $bookings = Booking::query()
            ->with(['details.roomType.images'])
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
    public function show(string $code): View
    {
        $booking = $this->findBooking($code, [
            'details.roomType.images', 'details.room', 'addons.addon', 'payments', 'statusLogs',
            'review', 'reschedules', 'cancellation',
        ]);

        Gate::authorize('view', $booking);

        return view('landing.customer.booking-detail', [
            'booking' => $booking,
            'canReschedule' => $this->canReschedule($booking),
            'canCancel' => in_array($booking->status, [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
                Booking::STATUS_CONFIRMED,
            ], true),
            'canReview' => $booking->status === Booking::STATUS_CHECKED_OUT && $booking->review === null,
            'rescheduleDeadline' => $this->rescheduleDeadline($booking),
        ]);
    }

    /** GET /my/bookings/{code}/reschedule */
    public function rescheduleForm(Request $request, string $code, AvailabilityService $availability): View|RedirectResponse
    {
        $booking = $this->findBooking($code, ['details.roomType']);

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
                $request->user()->id
            );
        } catch (RoomUnavailableException $e) {
            return back()->withInput()->with('error', 'Kamar pada tanggal baru tidak tersedia. Silakan pilih tanggal lain.');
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

        try {
            $bookings->processCancellation(
                $booking,
                $request->validated()['reason'],
                $request->user()->id
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('my.bookings.show', $booking->booking_code)
            ->with('success', 'Booking dibatalkan. Kuota kamar sudah dilepas.');
    }

    /** GET /my/bookings/{code}/voucher — E-Voucher PDF (aktif setelah confirmed). */
    public function voucher(string $code): Response|RedirectResponse
    {
        $booking = $this->findBooking($code, ['details.roomType', 'addons.addon']);

        Gate::authorize('view', $booking);

        if (! $this->isPaidStatus($booking)) {
            return redirect()
                ->route('my.bookings.show', $booking->booking_code)
                ->with('error', 'E-Voucher tersedia setelah booking terkonfirmasi.');
        }

        return Pdf::loadView('pdf.voucher', ['booking' => $booking])
            ->setPaper('a4')
            ->download('voucher-'.$booking->booking_code.'.pdf');
    }

    /** GET /my/bookings/{code}/invoice — Invoice PDF. */
    public function invoice(string $code): Response|RedirectResponse
    {
        $booking = $this->findBooking($code, [
            'details.roomType', 'addons.addon', 'payments',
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
