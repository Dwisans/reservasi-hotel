<?php

namespace App\Services;

use App\Exceptions\RoomUnavailableException;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Kuota & ketersediaan kamar.
 *
 * Aturan irisan tanggal (PRD-Backend.md §3.1):
 *   A.check_in < B.check_out && A.check_out > B.check_in
 *   Tanggal check-out tidak dihitung sebagai malam menginap.
 *
 * Booking yang dihitung "memakai kuota" hanyalah status aktif;
 * cancelled/expired/checked_out tidak lagi menahan kamar.
 */
class AvailabilityService
{
    public const ACTIVE_STATUSES = [
        Booking::STATUS_PENDING_PAYMENT,
        Booking::STATUS_WAITING_VERIFICATION,
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_CHECKED_IN,
    ];

    /**
     * Sisa kuota tipe kamar = jumlah unit fisik − unit yang sedang dibooking.
     *
     * `$excludeBookingId` dipakai saat reschedule: booking yang sedang diubah
     * tidak boleh dihitung sebagai pemakai kuota di tanggal barunya sendiri.
     */
    public function checkAvailability(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ): int {
        // Kamar berstatus maintenance tidak dapat dijual, jadi tidak dihitung
        // sebagai unit yang tersedia (selaras dengan getAvailablePhysicalRooms).
        $totalRooms = Room::where('room_type_id', $roomTypeId)
            ->where('status', '!=', Room::STATUS_MAINTENANCE)
            ->count();

        return max(0, $totalRooms - $this->bookedUnits($roomTypeId, $checkIn, $checkOut, $excludeBookingId));
    }

    /**
     * Unit kamar fisik yang bebas pada rentang tanggal (untuk alokasi check-in & walk-in).
     *
     * @return Collection<int, Room>
     */
    public function getAvailablePhysicalRooms(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut
    ): Collection {
        return Room::query()
            ->where('room_type_id', $roomTypeId)
            ->where('status', '!=', Room::STATUS_MAINTENANCE) // kamar rusak tidak bisa dipakai
            ->whereNotIn('id', $this->bookedRoomIds($roomTypeId, $checkIn, $checkOut))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();
    }

    /**
     * Dipanggil di dalam DB::transaction sebelum membuat booking.
     * Mengunci baris tipe kamar agar dua request bersamaan tidak sama-sama lolos.
     *
     * @throws RoomUnavailableException
     */
    public function lockAndValidateQuota(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        int $rooms = 1,
        ?int $excludeBookingId = null
    ): void {
        // lockForUpdate efektif di MySQL/InnoDB (PRD.md §2.4).
        RoomType::whereKey($roomTypeId)->lockForUpdate()->firstOrFail();

        if ($this->checkAvailability($roomTypeId, $checkIn, $checkOut, $excludeBookingId) < $rooms) {
            throw new RoomUnavailableException;
        }
    }

    /**
     * Validasi dasar rentang tanggal menginap.
     */
    public function isDateRangeValid(CarbonInterface|string $checkIn, CarbonInterface|string $checkOut): bool
    {
        $start = Carbon::parse($checkIn)->startOfDay();
        $end = Carbon::parse($checkOut)->startOfDay();

        return $end->gt($start) && $start->gte(now()->startOfDay());
    }

    /** Total unit yang sudah dibooking pada rentang tanggal. */
    private function bookedUnits(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ): int {
        return (int) $this->activeDetails($roomTypeId, $checkIn, $checkOut, $excludeBookingId)
            ->sum('booking_details.quantity');
    }

    /**
     * @return array<int, int>
     */
    private function bookedRoomIds(int $roomTypeId, CarbonInterface|string $checkIn, CarbonInterface|string $checkOut): array
    {
        return $this->activeDetails($roomTypeId, $checkIn, $checkOut)
            ->whereNotNull('booking_details.room_id')
            ->pluck('booking_details.room_id')
            ->all();
    }

    /**
     * Query dasar: rincian booking aktif untuk tipe kamar yang tanggalnya beririsan.
     */
    private function activeDetails(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ) {
        $start = Carbon::parse($checkIn)->toDateString();
        $end = Carbon::parse($checkOut)->toDateString();

        return BookingDetail::query()
            ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
            ->where('booking_details.room_type_id', $roomTypeId)
            ->whereIn('bookings.status', self::ACTIVE_STATUSES)
            // whereDate = portabel: kolom `date` di MySQL tersimpan tanpa jam,
            // sedangkan cast Eloquent di driver lain bisa menyertakan 00:00:00.
            ->whereDate('bookings.check_in_date', '<', $end)
            ->whereDate('bookings.check_out_date', '>', $start)
            ->when($excludeBookingId !== null, fn ($query) => $query->where('bookings.id', '!=', $excludeBookingId));
    }
}
