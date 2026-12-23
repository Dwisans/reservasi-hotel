<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\CheckInRequest;
use App\Http\Requests\Staff\CheckOutRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Front desk: daftar check-in/check-out (route #33–#35, PRD-Frontend.md §5.4).
 * Tanggal bisa dipilih agar tamu yang datang lebih awal/terlambat tetap terlayani.
 */
class FrontDeskController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        // Tutup otomatis booking confirmed yang tidak pernah check-in melewati batas check-out (No-Show).
        $this->bookings->markOverdueNoShows();

        $date = $request->filled('date')
            ? Carbon::parse((string) $request->input('date'))->startOfDay()
            : Carbon::today();
        $tabInput = $request->input('tab');
        $tab = in_array($tabInput, ['checkin', 'checkout', 'reservations'], true) ? $tabInput : 'checkin';

        // Tab Check-in Hari Ini hanya menampilkan kedatangan pada tanggal hari ini (atau tanggal terpilih bila disetel).
        $checkIns = Booking::with(['details.roomType', 'details.room', 'payments'])
            ->where('status', Booking::STATUS_CONFIRMED)
            ->whereDate('check_in_date', $date->toDateString())
            ->orderBy('customer_name')
            ->get();

        // Tab Semua Reservasi menampilkan seluruh reservasi terkonfirmasi (termasuk yang belum hari H).
        $allReservations = Booking::with(['details.roomType', 'details.room', 'payments'])
            ->where('status', Booking::STATUS_CONFIRMED)
            ->orderBy('check_in_date')
            ->orderBy('customer_name')
            ->get();

        // Tampilkan seluruh tamu berstatus checked_in agar early check-out maupun terlambat tetap bisa diproses.
        $checkOuts = Booking::with(['details.room', 'details.roomType', 'extraCharges', 'payments'])
            ->where('status', Booking::STATUS_CHECKED_IN)
            ->orderBy('check_out_date')
            ->orderBy('customer_name')
            ->get();

        $availableRooms = Room::with('roomType')
            ->where('status', Room::STATUS_AVAILABLE)
            ->orderBy('room_number')
            ->get();

        $unreadyRoomsCount = Room::whereIn('status', [
            Room::STATUS_DIRTY,
            Room::STATUS_CLEANING,
            Room::STATUS_MAINTENANCE,
        ])->count();

        $maintenanceRooms = Room::with('roomType')
            ->where('status', Room::STATUS_MAINTENANCE)
            ->orderBy('room_number')
            ->get();

        return view('admin.receptionist.front-desk', [
            'checkIns' => $checkIns,
            'allReservations' => $allReservations,
            'checkOuts' => $checkOuts,
            'availableRooms' => $availableRooms,
            'unreadyRoomsCount' => $unreadyRoomsCount,
            'maintenanceRooms' => $maintenanceRooms,
            'tab' => $tab,
            'date' => $date,
            'checkInStandardTime' => (string) config('booking.check_in_time', '14:00'),
            'checkOutStandardTime' => (string) config('booking.check_out_time', '12:00'),
            'lateGraceMinutes' => (int) config('booking.late_checkout_grace_minutes', 30),
            'lateFeePerHour' => (float) config('booking.late_checkout_fee_per_hour', 50000),
        ]);
    }

    public function checkIn(CheckInRequest $request, string $code): RedirectResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        $room = Room::findOrFail($request->integer('room_id'));

        try {
            $this->bookings->checkIn($booking, $room, $request->only([
                'check_in_time',
                'identity_type',
                'identity_number',
                'settle_remaining',
                'payment_method',
            ]));
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $timeLabel = filled($request->input('check_in_time')) ? ' pukul '.$request->input('check_in_time').' WIB' : '';

        return back()->with('success', 'Check-in '.$booking->customer_name.' ke kamar '.$room->room_number.$timeLabel.' berhasil.');
    }

    public function checkOut(CheckOutRequest $request, string $code): RedirectResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();

        $extras = collect($request->input('extra_charges', []))
            ->filter(fn ($line) => filled($line['description'] ?? null) && (float) ($line['amount'] ?? 0) > 0)
            ->values()
            ->all();

        try {
            $this->bookings->checkOut(
                $booking,
                $extras,
                (string) $request->input('payment_method'),
                null,
                $request->filled('check_out_time') ? (string) $request->input('check_out_time') : null
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $timeLabel = filled($request->input('check_out_time')) ? ' (pukul '.$request->input('check_out_time').' WIB)' : '';

        return back()->with('success', 'Check-out '.$booking->customer_name.$timeLabel.' berhasil. Kamar ditandai dirty.');
    }

    public function markNoShow(Request $request, string $code): RedirectResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();

        try {
            $this->bookings->markNoShow($booking, $request->user()?->id);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Reservasi '.$booking->booking_code.' ditandai No-Show. Kamar tetap tersedia dan pembayaran hangus sesuai kebijakan.');
    }
}
