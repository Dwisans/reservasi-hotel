<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomType;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Agregasi laporan pendapatan & okupansi (PRD-Backend.md §8).
 * Angka di halaman laporan, ekspor Excel, dan ekspor PDF berasal dari sini.
 */
class ReportService
{
    /** Status booking yang dihitung sebagai pendapatan (PRD-Backend §8). */
    public const REVENUE_STATUSES = [
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_CHECKED_IN,
        Booking::STATUS_CHECKED_OUT,
    ];

    /**
     * Pendapatan per tanggal check-in.
     *
     * @return array<int, array{date: string, label: string, revenue: float, bookings: int}>
     */
    public function dailyRevenue(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $roomTypeId = null
    ): array {
        [$start, $end] = $this->range($from, $to);

        $bookings = $this->bookingQuery($start, $end, $roomTypeId)
            ->get(['id', 'check_in_date', 'total_amount'])
            ->groupBy(fn (Booking $booking) => $booking->check_in_date->toDateString());

        $rows = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            $group = $bookings->get($key, collect());

            $rows[] = [
                'date' => $key,
                'label' => $date->translatedFormat('d M Y'),
                'revenue' => round((float) $group->sum('total_amount'), 2),
                'bookings' => $group->count(),
            ];
        }

        return $rows;
    }

    /**
     * Okupansi harian = (kamar terjual / kamar tersedia) × 100.
     * Kamar terjual dihitung dari booking yang menginap pada tanggal tersebut.
     *
     * @return array{days: array<int, array{date: string, label: string, sold: int, available: int, rate: float}>, average: float, sold_nights: int, available_nights: int}
     */
    public function occupancyRate(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $roomTypeId = null
    ): array {
        [$start, $end] = $this->range($from, $to);

        $available = Room::when($roomTypeId, fn ($query) => $query->where('room_type_id', $roomTypeId))->count();

        $details = BookingDetail::query()
            ->with('booking:id,check_in_date,check_out_date,status')
            ->whereHas('booking', function ($query) use ($start, $end) {
                $query->whereIn('status', self::REVENUE_STATUSES)
                    ->whereDate('check_in_date', '<=', $end->toDateString())
                    ->whereDate('check_out_date', '>', $start->toDateString());
            })
            ->when($roomTypeId, fn ($query) => $query->where('room_type_id', $roomTypeId))
            ->get(['id', 'booking_id', 'quantity']);

        $days = [];
        $soldNights = 0;

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $sold = 0;

            foreach ($details as $detail) {
                $booking = $detail->booking;

                if ($booking !== null
                    && $booking->check_in_date->lte($date)
                    && $booking->check_out_date->gt($date)) {
                    $sold += (int) $detail->quantity;
                }
            }

            $rate = $available > 0 ? round($sold / $available * 100, 2) : 0.0;
            $soldNights += $sold;

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('d M Y'),
                'sold' => $sold,
                'available' => $available,
                'rate' => $rate,
            ];
        }

        $availableNights = $available * count($days);

        return [
            'days' => $days,
            'average' => $availableNights > 0 ? round($soldNights / $availableNights * 100, 2) : 0.0,
            'sold_nights' => $soldNights,
            'available_nights' => $availableNights,
        ];
    }

    /**
     * Pendapatan kamar per tipe pada rentang tanggal (dari harga per malam).
     *
     * @return array<int, array{room_type: string, revenue: float, room_nights: int, bookings: int}>
     */
    public function revenueByRoomType(CarbonInterface|string $from, CarbonInterface|string $to): array
    {
        [$start, $end] = $this->range($from, $to);

        $details = BookingDetail::query()
            ->with([
                'roomType:id,name',
                'booking:id,check_in_date,status',
            ])
            ->whereHas('booking', function ($query) use ($start, $end) {
                $query->whereIn('status', self::REVENUE_STATUSES)
                    ->whereDate('check_in_date', '>=', $start->toDateString())
                    ->whereDate('check_in_date', '<=', $end->toDateString());
            })
            ->get(['id', 'booking_id', 'room_type_id', 'quantity', 'price_per_night']);

        $rows = [];

        foreach ($details as $detail) {
            $name = $detail->roomType?->name ?? 'Tipe kamar';
            $rows[$name] ??= ['room_type' => $name, 'revenue' => 0.0, 'room_nights' => 0, 'bookings' => 0];

            $rows[$name]['bookings']++;

            foreach ($detail->price_per_night ?? [] as $night) {
                $date = Carbon::parse($night['date'] ?? null);

                if ($date->lt($start) || $date->gt($end)) {
                    continue;
                }

                $rows[$name]['revenue'] += (float) ($night['price'] ?? 0) * (int) $detail->quantity;
                $rows[$name]['room_nights'] += (int) $detail->quantity;
            }
        }

        $rows = array_values(array_map(function (array $row) {
            $row['revenue'] = round($row['revenue'], 2);

            return $row;
        }, $rows));

        usort($rows, fn (array $a, array $b) => $b['revenue'] <=> $a['revenue']);

        return $rows;
    }

    /**
     * Ringkasan kartu laporan.
     *
     * @return array{revenue: float, bookings: int, occupancy: float, avg_nights: float, room_nights: int}
     */
    public function summary(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $roomTypeId = null
    ): array {
        [$start, $end] = $this->range($from, $to);

        $bookings = $this->bookingQuery($start, $end, $roomTypeId)->get(['id', 'total_amount', 'total_nights']);
        $occupancy = $this->occupancyRate($start, $end, $roomTypeId);

        return [
            'revenue' => round((float) $bookings->sum('total_amount'), 2),
            'bookings' => $bookings->count(),
            'occupancy' => $occupancy['average'],
            'avg_nights' => $bookings->isNotEmpty() ? round((float) $bookings->avg('total_nights'), 1) : 0.0,
            'room_nights' => $occupancy['sold_nights'],
        ];
    }

    /** Baris siap ekspor (dipakai Excel & PDF). */
    public function forExport(CarbonInterface|string $from, CarbonInterface|string $to, ?int $roomTypeId = null): array
    {
        [$start, $end] = $this->range($from, $to);

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'summary' => $this->summary($start, $end, $roomTypeId),
            'daily' => $this->dailyRevenue($start, $end, $roomTypeId),
            'occupancy' => $this->occupancyRate($start, $end, $roomTypeId),
            'by_room_type' => $this->revenueByRoomType($start, $end),
            'room_type' => $roomTypeId !== null ? RoomType::find($roomTypeId)?->name : null,
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(CarbonInterface|string $from, CarbonInterface|string $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    private function bookingQuery(Carbon $start, Carbon $end, ?int $roomTypeId)
    {
        return Booking::query()
            ->whereIn('status', self::REVENUE_STATUSES)
            ->whereDate('check_in_date', '>=', $start->toDateString())
            ->whereDate('check_in_date', '<=', $end->toDateString())
            ->when($roomTypeId, fn ($query) => $query->whereHas(
                'details',
                fn ($detail) => $detail->where('room_type_id', $roomTypeId)
            ));
    }
}
