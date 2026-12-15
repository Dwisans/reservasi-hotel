<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\RoomStatusRequest;
use App\Models\Room;
use App\Models\RoomStatusLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Papan status kamar housekeeping (route #38–#39, PRD-Frontend.md §5.6).
 */
class HousekeepingController extends Controller
{
    /**
     * Transisi status fisik yang sah (docs/KONTRAK-DATA.md §6.3).
     *
     * @var array<string, array<int, string>>
     */
    private const TRANSITIONS = [
        Room::STATUS_AVAILABLE => [Room::STATUS_OCCUPIED, Room::STATUS_MAINTENANCE],
        Room::STATUS_OCCUPIED => [Room::STATUS_DIRTY],
        Room::STATUS_DIRTY => [Room::STATUS_CLEANING],
        Room::STATUS_CLEANING => [Room::STATUS_AVAILABLE, Room::STATUS_MAINTENANCE],
        Room::STATUS_MAINTENANCE => [Room::STATUS_AVAILABLE],
    ];

    public function index(Request $request): View
    {
        $status = $request->input('status');

        $rooms = Room::with('roomType')
            ->when(in_array($status, array_keys(self::TRANSITIONS), true),
                fn ($query) => $query->where('status', $status))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        // Muat booking aktif yang sudah dialokasikan ke kamar.
        $occupiedBookings = \App\Models\BookingDetail::with('booking')
            ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
            ->whereIn('bookings.status', \App\Services\AvailabilityService::ACTIVE_STATUSES)
            ->whereNotNull('booking_details.room_id')
            ->get()
            ->groupBy('room_id');

        $summary = [];

        foreach (array_keys(self::TRANSITIONS) as $key) {
            $summary[$key] = Room::where('status', $key)->count();
        }

        return view('admin.housekeeping.room-board', [
            'roomsByFloor' => $rooms->groupBy('floor'),
            'summary' => $summary,
            'status' => $status,
            'occupiedBookings' => $occupiedBookings,
        ]);
    }

    /**
     * Optimistic update: transisi dihitung dari status saat ini. Bila staf lain
     * sudah mengubahnya lebih dulu, transisi menjadi tidak sah → 409.
     */
    public function updateStatus(RoomStatusRequest $request, Room $room): JsonResponse
    {
        $newStatus = (string) $request->input('status');

        $result = DB::transaction(function () use ($room, $newStatus, $request) {
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $room->status;

            if (! in_array($newStatus, self::TRANSITIONS[$oldStatus] ?? [], true)) {
                return null;
            }

            $room->update(['status' => $newStatus]);

            RoomStatusLog::create([
                'room_id' => $room->id,
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'notes' => $request->input('notes'),
            ]);

            return $room->fresh();
        });

        if ($result === null) {
            return response()->json([
                'message' => 'Status kamar sudah berubah. Silakan muat ulang data.',
            ], 409);
        }

        return response()->json(['room' => $result]);
    }
}
