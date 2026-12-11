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

        $tab = $request->input('tab') === 'checkout' ? 'checkout' : 'checkin';

        $checkIns = Booking::with(['details.roomType', 'payments'])
            ->where('status', Booking::STATUS_CONFIRMED)
            ->whereDate('check_in_date', $date->toDateString())
            ->orderBy('customer_name')
            ->get();

        $checkOuts = Booking::with(['details.room', 'extraCharges', 'payments'])
            ->where('status', Booking::STATUS_CHECKED_IN)
            ->whereDate('check_out_date', $date->toDateString())
            ->orderBy('customer_name')
            ->get();

        $availableRooms = Room::with('roomType')
            ->where('status', Room::STATUS_AVAILABLE)
            ->orderBy('room_number')
            ->get();

        return view('admin.receptionist.front-desk', [
            'checkIns' => $checkIns,
            'checkOuts' => $checkOuts,
            'availableRooms' => $availableRooms,
            'tab' => $tab,
            'date' => $date,
        ]);
    }

    public function checkIn(CheckInRequest $request, string $code): RedirectResponse
    {
        $booking = Booking::where('booking_code', $code)->firstOrFail();
        $room = Room::findOrFail($request->integer('room_id'));

        try {
            $this->bookings->checkIn($booking, $room, $request->only(['identity_type', 'identity_number']));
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
