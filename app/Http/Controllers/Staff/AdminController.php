<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dashboard panel staf (route #29, PRD-Frontend.md §5.1).
 * Varian housekeeping menampilkan ringkasan kamar, bukan pendapatan.
 */
class AdminController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $today = Carbon::today();

        $stats = [
            'revenue_today' => (float) Payment::where('status', Payment::STATUS_SUCCESS)
                ->whereRaw('DATE(COALESCE(paid_at, updated_at)) = ?', [$today->toDateString()])
                ->sum('amount'),
            'occupancy_today' => $this->occupancyRate(),
            'checkin_today' => Booking::where('status', Booking::STATUS_CONFIRMED)
                ->whereDate('check_in_date', $today)
                ->count(),
            'checkout_today' => Booking::where('status', Booking::STATUS_CHECKED_IN)
                ->whereDate('check_out_date', $today)
                ->count(),
            'dirty_rooms' => Room::where('status', Room::STATUS_DIRTY)->count(),
            'pending_verifications' => Payment::where('payment_type', Payment::TYPE_MANUAL)
                ->where('status', Payment::STATUS_PENDING)
                ->count(),
        ];

        $roomSummary = $this->roomSummary();
        $revenueTrend = $this->revenueTrend();
        $recentBookings = Booking::with('details.roomType')->latest()->limit(8)->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'roomSummary' => $roomSummary,
            'revenueTrend' => $revenueTrend,
            'recentBookings' => $recentBookings,
            'isHousekeeping' => $user?->role === User::ROLE_HOUSEKEEPING,
        ]);
    }

    private function occupancyRate(): float
    {
        $total = Room::count();

        if ($total === 0) {
            return 0.0;
        }

        return round(Room::where('status', Room::STATUS_OCCUPIED)->count() / $total * 100, 1);
    }

    /** @return array<string, int> jumlah kamar per status fisik */
    private function roomSummary(): array
    {
        $counts = Room::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $summary = [];

        foreach ([Room::STATUS_AVAILABLE, Room::STATUS_OCCUPIED, Room::STATUS_DIRTY, Room::STATUS_CLEANING, Room::STATUS_MAINTENANCE] as $status) {
            $summary[$status] = (int) ($counts[$status] ?? 0);
        }

        return $summary;
    }

    /**
     * Tren pendapatan 7 hari terakhir dari pembayaran sukses.
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function revenueTrend(): array
    {
        $start = Carbon::today()->subDays(6);

        $rows = Payment::where('status', Payment::STATUS_SUCCESS)
            ->whereRaw('DATE(COALESCE(paid_at, updated_at)) >= ?', [$start->toDateString()])
            ->get(['amount', 'paid_at', 'updated_at'])
            ->groupBy(fn (Payment $payment) => ($payment->paid_at ?? $payment->updated_at)->toDateString())
            ->map(fn ($group) => (float) $group->sum('amount'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $labels[] = $date->translatedFormat('d M');
            $values[] = (float) ($rows[$date->toDateString()] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
