<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\RoomStatusRequest;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Papan status kamar housekeeping (route #38–#39, PRD-Frontend.md §5.6).
 */
class HousekeepingController extends Controller
{
    /**
     * Transisi status fisik yang sah (docs/KONTRAK-DATA.md §6.3).
     * Aturan ketat: occupied <-> dirty diatur oleh check-in/check-out Front Desk.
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
        $today = Carbon::today()->toDateString();

        $rooms = Room::with('roomType')
            ->when(in_array($status, array_keys(self::TRANSITIONS), true),
                fn ($query) => $query->where('status', $status))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        // Muat booking aktif yang sudah dialokasikan ke kamar (select booking_details.* agar id tidak tertimpa).
        $allocatedDetails = BookingDetail::query()
            ->select('booking_details.*')
            ->with('booking')
            ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
            ->whereIn('bookings.status', AvailabilityService::ACTIVE_STATUSES)
            ->whereNotNull('booking_details.room_id')
            ->get();

        $occupiedBookings = $allocatedDetails->groupBy('room_id');

        $checkInToday = [];
        $checkOutToday = [];

        foreach ($allocatedDetails as $detail) {
            if ($detail->booking === null) {
                continue;
            }

            if ($detail->booking->check_in_date?->toDateString() === $today) {
                $checkInToday[$detail->room_id][] = $detail->booking;
            }

            if ($detail->booking->check_out_date?->toDateString() === $today) {
                $checkOutToday[$detail->room_id][] = $detail->booking;
            }
        }

        $counts = Room::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $summary = [];

        foreach (array_keys(self::TRANSITIONS) as $key) {
            $summary[$key] = (int) ($counts[$key] ?? 0);
        }

        $canMutate = in_array(Auth::user()?->role, [User::ROLE_ADMIN, User::ROLE_HOUSEKEEPING], true);

        return view('admin.housekeeping.room-board', [
            'roomsByFloor' => $rooms->groupBy('floor'),
            'summary' => $summary,
            'status' => $status,
            'occupiedBookings' => $occupiedBookings,
            'checkInToday' => $checkInToday,
            'checkOutToday' => $checkOutToday,
            'canMutate' => $canMutate,
        ]);
    }

    /**
     * Optimistic update: transisi dihitung dari status saat ini. Bila staf lain
     * sudah mengubahnya lebih dulu, transisi menjadi tidak sah → 409.
     */
    public function updateStatus(RoomStatusRequest $request, Room $room): JsonResponse
    {
        $newStatus = (string) $request->input('status');
        $notes = $request->filled('notes') ? trim((string) $request->input('notes')) : null;

        $result = DB::transaction(function () use ($room, $newStatus, $notes, $request) {
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $room->status;

            if (! in_array($newStatus, self::TRANSITIONS[$oldStatus] ?? [], true)) {
                return null;
            }

            // Catatan kartu kamar hanya tampil saat laporan kerusakan masuk (maintenance),
            // dan otomatis dibersihkan begitu kamar kembali siap disewakan (available).
            $roomUpdates = ['status' => $newStatus];
            if ($newStatus === Room::STATUS_MAINTENANCE) {
                $roomUpdates['notes'] = $notes;
            } elseif ($newStatus === Room::STATUS_AVAILABLE) {
                $roomUpdates['notes'] = null;
            }

            $room->update($roomUpdates);

            RoomStatusLog::create([
                'room_id' => $room->id,
                'user_id' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'notes' => $notes,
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
