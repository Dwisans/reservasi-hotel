<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingDetail;
use App\Models\Cancellation;
use App\Models\ExtraCharge;
use App\Models\Payment;
use App\Models\Review;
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
    public function revenueByRoomType(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        string $rankBy = 'revenue'
    ): array {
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

        $totalRoomRevenue = array_sum(array_column($rows, 'revenue'));
        $totalBookings = array_sum(array_column($rows, 'bookings'));

        $rows = array_map(function (array $row) use ($totalRoomRevenue, $totalBookings) {
            $row['adr'] = $row['room_nights'] > 0
                ? round($row['revenue'] / $row['room_nights'], 2)
                : 0.0;
            $row['share_pct'] = $totalRoomRevenue > 0
                ? round($row['revenue'] / $totalRoomRevenue * 100, 1)
                : 0.0;
            $row['order_share_pct'] = $totalBookings > 0
                ? round($row['bookings'] / $totalBookings * 100, 1)
                : 0.0;

            return $row;
        }, $rows);

        if ($rankBy === 'orders') {
            usort($rows, fn (array $a, array $b) => $b['bookings'] <=> $a['bookings']
                ?: $b['room_nights'] <=> $a['room_nights']
                ?: $b['revenue'] <=> $a['revenue']);
        } else {
            usort($rows, fn (array $a, array $b) => $b['revenue'] <=> $a['revenue']
                ?: $b['bookings'] <=> $a['bookings']);
        }

        return $rows;
    }

    /**
     * Ringkasan kartu laporan & metrik bisnis perhotelan (ADR, RevPAR, Pertumbuhan).
     *
     * @return array{
     *   revenue: float, bookings: int, occupancy: float, avg_nights: float, room_nights: int,
     *   room_revenue: float, addon_revenue: float, discount_total: float, tax_revenue: float,
     *   extra_revenue: float, adr: float, revpar: float, prev_revenue: float, growth_pct: ?float
     * }
     */
    public function summary(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $roomTypeId = null
    ): array {
        [$start, $end] = $this->range($from, $to);

        $bookings = $this->bookingQuery($start, $end, $roomTypeId)
            ->get(['id', 'subtotal', 'addon_total', 'discount_amount', 'tax_amount', 'total_amount', 'total_nights']);
        $occupancy = $this->occupancyRate($start, $end, $roomTypeId);

        $bookingIds = $bookings->pluck('id')->all();
        $extraRevenue = empty($bookingIds)
            ? 0.0
            : round((float) ExtraCharge::whereIn('booking_id', $bookingIds)->sum('amount'), 2);

        $roomRevenue = round((float) $bookings->sum('subtotal'), 2);
        $soldNights = (int) $occupancy['sold_nights'];
        $availableNights = (int) $occupancy['available_nights'];

        $periodDays = max(1, $start->diffInDays($end) + 1);
        $prevEnd = $start->copy()->subDay();
        $prevStart = $prevEnd->copy()->subDays($periodDays - 1);
        $prevRevenue = round((float) $this->bookingQuery($prevStart, $prevEnd, $roomTypeId)->sum('total_amount'), 2);
        $currentRevenue = round((float) $bookings->sum('total_amount'), 2);

        $growthPct = $prevRevenue > 0
            ? round(($currentRevenue - $prevRevenue) / $prevRevenue * 100, 1)
            : null;

        $refundDoneQuery = Cancellation::query()
            ->where('refund_status', 'done')
            ->whereRaw('DATE(COALESCE(refund_completed_at, updated_at)) >= ?', [$start->toDateString()])
            ->whereRaw('DATE(COALESCE(refund_completed_at, updated_at)) <= ?', [$end->toDateString()])
            ->when($roomTypeId, fn ($q) => $q->whereHas(
                'booking.details',
                fn ($detail) => $detail->where('room_type_id', $roomTypeId)
            ));

        $refundCompletedTotal = round((float) (clone $refundDoneQuery)->sum('refund_amount'), 2);
        $refundCompletedCount = (int) (clone $refundDoneQuery)->count();

        $refundPendingTotal = round((float) Cancellation::query()
            ->where('status', Cancellation::STATUS_APPROVED)
            ->where('refund_eligible', true)
            ->where('refund_status', 'pending')
            ->when($roomTypeId, fn ($q) => $q->whereHas(
                'booking.details',
                fn ($detail) => $detail->where('room_type_id', $roomTypeId)
            ))
            ->sum('refund_amount'), 2);

        $cashInflowTotal = round((float) Payment::query()
            ->where('status', Payment::STATUS_SUCCESS)
            ->whereRaw('DATE(COALESCE(verified_at, updated_at)) >= ?', [$start->toDateString()])
            ->whereRaw('DATE(COALESCE(verified_at, updated_at)) <= ?', [$end->toDateString()])
            ->when($roomTypeId, fn ($q) => $q->whereHas(
                'booking.details',
                fn ($detail) => $detail->where('room_type_id', $roomTypeId)
            ))
            ->sum('amount'), 2);

        $netCashTotal = round($cashInflowTotal - $refundCompletedTotal, 2);

        return [
            'revenue' => $currentRevenue,
            'cash_inflow_total' => $cashInflowTotal,
            'net_cash_total' => $netCashTotal,
            'refund_completed_total' => $refundCompletedTotal,
            'refund_completed_count' => $refundCompletedCount,
            'refund_pending_total' => $refundPendingTotal,
            'bookings' => $bookings->count(),
            'occupancy' => $occupancy['average'],
            'avg_nights' => $bookings->isNotEmpty() ? round((float) $bookings->avg('total_nights'), 1) : 0.0,
            'room_nights' => $soldNights,
            'room_revenue' => $roomRevenue,
            'addon_revenue' => round((float) $bookings->sum('addon_total'), 2),
            'discount_total' => round((float) $bookings->sum('discount_amount'), 2),
            'tax_revenue' => round((float) $bookings->sum('tax_amount'), 2),
            'extra_revenue' => $extraRevenue,
            'adr' => $soldNights > 0 ? round($roomRevenue / $soldNights, 2) : 0.0,
            'revpar' => $availableNights > 0 ? round($roomRevenue / $availableNights, 2) : 0.0,
            'prev_revenue' => $prevRevenue,
            'growth_pct' => $growthPct,
        ];
    }

    /**
     * Insight bisnis tambahan: kanal penjualan (online vs walk-in), pembatalan,
     * sisa tagihan (DP), add-on terlaris, dan skor kepuasan tamu.
     *
     * @return array<string, mixed>
     */
    public function businessInsights(
        CarbonInterface|string $from,
        CarbonInterface|string $to,
        ?int $roomTypeId = null,
        string $rankBy = 'revenue'
    ): array {
        [$start, $end] = $this->range($from, $to);

        $bookings = $this->bookingQuery($start, $end, $roomTypeId)
            ->get(['id', 'user_id', 'status', 'total_amount', 'remaining_amount']);

        $onlineBookings = $bookings->whereNotNull('user_id');
        $walkInBookings = $bookings->whereNull('user_id');
        $totalCount = max(1, $bookings->count());

        $cancelledQuery = Booking::query()
            ->where('status', Booking::STATUS_CANCELLED)
            ->whereDate('check_in_date', '>=', $start->toDateString())
            ->whereDate('check_in_date', '<=', $end->toDateString())
            ->when($roomTypeId, fn ($query) => $query->whereHas(
                'details',
                fn ($detail) => $detail->where('room_type_id', $roomTypeId)
            ));

        $cancelledIds = (clone $cancelledQuery)->pluck('id')->all();
        $cancelledCount = count($cancelledIds);
        $refundEligibleCount = empty($cancelledIds)
            ? 0
            : Cancellation::whereIn('booking_id', $cancelledIds)->where('refund_eligible', true)->count();

        $totalAttempted = $bookings->count() + $cancelledCount;

        $bookingIds = $bookings->pluck('id')->all();
        $topAddons = empty($bookingIds)
            ? []
            : BookingAddon::query()
                ->with('addon:id,name')
                ->whereIn('booking_id', $bookingIds)
                ->get(['addon_id', 'quantity', 'total_price'])
                ->groupBy('addon_id')
                ->map(function ($group) {
                    $first = $group->first();

                    return [
                        'name' => $first?->addon?->name ?? 'Layanan Tambahan',
                        'quantity' => (int) $group->sum('quantity'),
                        'revenue' => round((float) $group->sum('total_price'), 2),
                    ];
                })
                ->sortByDesc($rankBy === 'orders' ? 'quantity' : 'revenue')
                ->take(5)
                ->values()
                ->all();

        $publishedReviews = Review::query()->where('is_published', true);
        $reviewTotal = (clone $publishedReviews)->count();
        $reviewAvg = $reviewTotal > 0 ? round((float) (clone $publishedReviews)->avg('rating'), 1) : 0.0;

        $pendingReceivable = round((float) $bookings
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN])
            ->sum('remaining_amount'), 2);

        return [
            'channels' => [
                'online' => [
                    'count' => $onlineBookings->count(),
                    'revenue' => round((float) $onlineBookings->sum('total_amount'), 2),
                    'share_pct' => $bookings->isNotEmpty() ? round($onlineBookings->count() / $totalCount * 100, 1) : 0.0,
                ],
                'walk_in' => [
                    'count' => $walkInBookings->count(),
                    'revenue' => round((float) $walkInBookings->sum('total_amount'), 2),
                    'share_pct' => $bookings->isNotEmpty() ? round($walkInBookings->count() / $totalCount * 100, 1) : 0.0,
                ],
            ],
            'cancellations' => [
                'count' => $cancelledCount,
                'rate_pct' => $totalAttempted > 0 ? round($cancelledCount / $totalAttempted * 100, 1) : 0.0,
                'refund_eligible' => $refundEligibleCount,
            ],
            'pending_receivable' => $pendingReceivable,
            'top_addons' => $topAddons,
            'reviews' => [
                'total' => $reviewTotal,
                'average' => $reviewAvg,
            ],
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
            'insights' => $this->businessInsights($start, $end, $roomTypeId),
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
