<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Kalender okupansi / tape chart (route #30, PRD-Frontend.md §5.2).
 * Baris = unit kamar fisik, kolom = tanggal.
 */
class TapeChartController extends Controller
{
    public function __construct(private AvailabilityService $availability) {}

    public function index(Request $request): View
    {
        $start = $request->filled('start_date')
            ? Carbon::parse((string) $request->input('start_date'))->startOfDay()
            : Carbon::today();

        $days = 14;
        $dates = collect(range(0, $days - 1))->map(fn (int $i) => $start->copy()->addDays($i));
        $end = $start->copy()->addDays($days);

        $rooms = Room::with('roomType')
            ->when($request->filled('room_type_id'), fn ($query) => $query->where('room_type_id', $request->integer('room_type_id')))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        $bookings = Booking::with('details')
            ->whereIn('status', AvailabilityService::ACTIVE_STATUSES)
            ->whereDate('check_in_date', '<', $end->toDateString())
            ->whereDate('check_out_date', '>', $start->toDateString())
            ->get();

        // cells[room_id][Y-m-d] = Booking, hanya untuk kamar yang sudah dialokasikan.
        $cells = [];

        foreach ($bookings as $booking) {
            foreach ($booking->details as $detail) {
                if ($detail->room_id === null) {
                    continue;
                }

                $cursor = $booking->check_in_date->copy();

                while ($cursor->lt($booking->check_out_date)) {
                    $cells[$detail->room_id][$cursor->toDateString()] = $booking;
                    $cursor->addDay();
                }
            }
        }

        return view('admin.receptionist.tape-chart', [
            'rooms' => $rooms,
            'bookings' => $bookings,
            'dates' => $dates,
            'start' => $start,
            'end' => $end,
            'cells' => $cells,
        ]);
    }
}
