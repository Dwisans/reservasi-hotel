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
        Booking::STATUS_CANCELLATION_REQUESTED,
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
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ): Collection {
        $includesToday = Carbon::parse($checkIn)->startOfDay()->lte(now()->startOfDay());

        return Room::query()
            ->where('room_type_id', $roomTypeId)
            ->where('status', '!=', Room::STATUS_MAINTENANCE) // kamar rusak tidak bisa dipakai
            ->when($includesToday, fn ($q) => $q->where('status', Room::STATUS_AVAILABLE))
            ->whereNotIn('id', $this->bookedRoomIds($roomTypeId, $checkIn, $checkOut, $excludeBookingId))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();
    }

    /**
     * Daftar seluruh kamar fisik pada kategori beserta status bisa dipilih / tidak pada rentang tanggal.
     * Digunakan oleh UI detail kamar dan checkout agar jumlah kamar kategori tetap utuh (mis. n/4)
     * namun unit terpakai / maintenance tampil nonaktif.
     *
     * @return Collection<int, array{id: int, floor: int, room_number: string, status: string, is_selectable: bool, unavailable_reason: ?string}>
     */
    public function getRoomsWithAvailabilityStatus(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ): Collection {
        return $this->getRoomsWithAvailabilityStatusByTypes(
            [$roomTypeId],
            $checkIn,
            $checkOut,
            $excludeBookingId
        )->get($roomTypeId, collect());
    }

    /**
     * Versi batch (2 query untuk semua tipe kamar sekaligus) untuk mencegah N+1 query di beranda & katalog.
     *
     * @param  array<int, int>  $roomTypeIds
     * @return Collection<int, Collection<int, array{id: int, floor: int, room_number: string, status: string, is_selectable: bool, unavailable_reason: ?string}>>
     */
    public function getRoomsWithAvailabilityStatusByTypes(
        array $roomTypeIds,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ): Collection {
        $ids = array_values(array_unique(array_filter(array_map('intval', $roomTypeIds))));

        if ($ids === []) {
            return collect();
        }

        $includesToday = Carbon::parse($checkIn)->startOfDay()->lte(now()->startOfDay());
        $start = Carbon::parse($checkIn)->toDateString();
        $end = Carbon::parse($checkOut)->toDateString();

        $roomsByType = Room::query()
            ->whereIn('room_type_id', $ids)
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get()
            ->groupBy('room_type_id');

        $activeByType = BookingDetail::query()
            ->join('bookings', 'bookings.id', '=', 'booking_details.booking_id')
            ->whereIn('booking_details.room_type_id', $ids)
            ->whereIn('bookings.status', self::ACTIVE_STATUSES)
            ->whereDate('bookings.check_in_date', '<', $end)
            ->whereDate('bookings.check_out_date', '>', $start)
            ->when($excludeBookingId !== null, fn ($query) => $query->where('bookings.id', '!=', $excludeBookingId))
            ->get(['booking_details.room_type_id', 'booking_details.room_id', 'booking_details.quantity'])
            ->groupBy('room_type_id');

        $result = collect();

        foreach ($ids as $typeId) {
            $rooms = $roomsByType->get($typeId, collect());
            $details = $activeByType->get($typeId, collect());

            $bookedIds = $details->pluck('room_id')->filter()->map(fn ($id) => (int) $id)->all();
            $totalBookedUnits = (int) $details->sum('quantity');
            $unallocatedSlots = max(0, $totalBookedUnits - count($bookedIds));

            $mapped = $rooms->map(function (Room $room) use ($includesToday, $bookedIds, &$unallocatedSlots) {
                $isMaintenance = $room->status === Room::STATUS_MAINTENANCE;
                $isBooked = in_array((int) $room->id, $bookedIds, true);
                $isNotReadyToday = $includesToday && $room->status !== Room::STATUS_AVAILABLE;

                $reason = null;
                $isSelectable = true;

                if ($isMaintenance) {
                    $isSelectable = false;
                    $reason = 'Perbaikan';
                } elseif ($isBooked || ($includesToday && $room->status === Room::STATUS_OCCUPIED)) {
                    $isSelectable = false;
                    $reason = 'Terpakai';
                } elseif ($isNotReadyToday) {
                    $isSelectable = false;
                    $reason = 'Dibersihkan';
                } elseif ($unallocatedSlots > 0) {
                    $isSelectable = false;
                    $reason = 'Terpakai';
                    $unallocatedSlots--;
                }

                return [
                    'id' => (int) $room->id,
                    'floor' => (int) $room->floor,
                    'room_number' => $room->room_number,
                    'status' => $room->status,
                    'is_selectable' => $isSelectable,
                    'unavailable_reason' => $reason,
                ];
            });

            $result->put($typeId, $mapped);
        }

        return $result;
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
    private function bookedRoomIds(
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        ?int $excludeBookingId = null
    ): array {
        return $this->activeDetails($roomTypeId, $checkIn, $checkOut, $excludeBookingId)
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
