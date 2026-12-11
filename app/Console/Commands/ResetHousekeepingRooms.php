<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Kamar yang melewati jam check-out dan masih `occupied` ditandai `dirty`.
 * Dijadwalkan setiap hari 12.00 (PRD-Backend.md §5.2).
 */
class ResetHousekeepingRooms extends Command
{
    protected $signature = 'housekeeping:daily-reset';

    protected $description = 'Tandai kamar lewat jam check-out sebagai dirty';

    public function handle(): int
    {
        $adminId = User::where('role', User::ROLE_ADMIN)->value('id');

        $roomIds = BookingDetail::query()
            ->whereNotNull('room_id')
            ->whereHas('booking', function ($query) {
                $query->where('status', Booking::STATUS_CHECKED_IN)
                    ->whereDate('check_out_date', '<=', now()->toDateString());
            })
            ->pluck('room_id');

        $rooms = Room::whereIn('id', $roomIds)
            ->where('status', Room::STATUS_OCCUPIED)
            ->get();

        foreach ($rooms as $room) {
            DB::transaction(function () use ($room, $adminId) {
                $room->update(['status' => Room::STATUS_DIRTY]);

                if ($adminId !== null) {
                    RoomStatusLog::create([
                        'room_id' => $room->id,
                        'user_id' => $adminId,
                        'old_status' => Room::STATUS_OCCUPIED,
                        'new_status' => Room::STATUS_DIRTY,
                        'notes' => 'Reset harian: melewati jam check-out.',
                    ]);
                }
            });
        }

        $this->info($rooms->count().' kamar ditandai dirty.');

        return self::SUCCESS;
    }
}
