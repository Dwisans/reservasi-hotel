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
        ]);
    }

    public function checkIn(CheckInRequest $request, string $code): RedirectResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        $room = Room::findOrFail($request->integer('room_id'));

        try {
            $this->bookings->checkIn($booking, $room, $request->only([
                'identity_type',
                'identity_number',
                'settle_remaining',
                'payment_method',
            ]));
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Check-in '.$booking->customer_name.' ke kamar '.$room->room_number.' berhasil.');
    }

    public function checkOut(CheckOutRequest $request, string $code): RedirectResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();

        $extras = collect($request->input('extra_charges', []))
            ->filter(fn ($line) => filled($line['description'] ?? null) && (float) ($line['amount'] ?? 0) > 0)
            ->values()
            ->all();

        try {
            $this->bookings->checkOut($booking, $extras, (string) $request->input('payment_method'));
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Check-out '.$booking->customer_name.' berhasil. Kamar ditandai dirty.');
    }
}
