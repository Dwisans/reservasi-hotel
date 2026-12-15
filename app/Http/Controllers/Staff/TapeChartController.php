<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Kalender okupansi / tape chart (route #30, PRD-Frontend.md §5.2).
 * Baris = unit kamar fisik, kolom = tanggal.
 *
 * Booking online belum punya nomor kamar sampai check-in (KONTRAK-DATA §2.2),
 * jadi booking aktif yang belum dialokasikan ditampilkan pada baris per tipe kamar
 * agar resepsionis tetap melihat reservasi terverifikasi.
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

        $bookings = Booking::with(['details.roomType'])
            ->whereIn('status', AvailabilityService::ACTIVE_STATUSES)
            ->whereDate('check_in_date', '<', $end->toDateString())
            ->whereDate('check_out_date', '>', $start->toDateString())
            ->orderBy('check_in_date')
            ->get();

        // cells[room_id][Y-m-d] = Booking untuk kamar yang sudah dialokasikan.
        $cells = [];

        // provisionalCells[room_type_id][Y-m-d] = Array of Bookings yang belum punya nomor kamar.
        $provisionalCells = [];

        // unassigned[room_type_id][Y-m-d][] = Booking yang belum punya nomor kamar (untuk tabel bawah).
        $unassigned = [];

        foreach ($bookings as $booking) {
            // Potong rentang booking ke rentang tanggal yang sedang ditampilkan.
            $from = $booking->check_in_date->copy()->max($start);
            $to = $booking->check_out_date->copy()->min($end);

            foreach ($booking->details as $detail) {
                for ($cursor = $from->copy(); $cursor->lt($to); $cursor->addDay()) {
                    $key = $cursor->toDateString();

                    if ($detail->room_id === null) {
                        $unassigned[$detail->room_type_id][$key][] = $booking;
                        $provisionalCells[$detail->room_type_id][$key][] = $booking;
                    } else {
                        $cells[$detail->room_id][$key] = $booking;
                    }
                }
            }
        }

        $unassignedRoomTypes = RoomType::whereIn('id', array_keys($unassigned))
            ->orderBy('name')
            ->get();

        return view('admin.receptionist.tape-chart', [
            'rooms' => $rooms,
            'bookings' => $bookings,
            'dates' => $dates,
            'start' => $start,
            'end' => $end,
            'cells' => $cells,
            'provisionalCells' => $provisionalCells,
            'unassigned' => $unassigned,
            'unassignedRoomTypes' => $unassignedRoomTypes,
        ]);
    }
}
