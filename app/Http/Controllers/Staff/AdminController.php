<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Cancellation;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Dashboard panel staf (route #29, PRD-Frontend.md §5.1).
 * Admin melihat KPI bisnis (MTD, ADR, RevPAR, performa tipe kamar),
 * Resepsionis fokus operasional front desk, dan Housekeeping fokus status kamar.
 */
class AdminController extends Controller
{
    public function index(ReportService $reports): View
    {
        $user = Auth::user();
        $today = Carbon::today();
        $todayStr = $today->toDateString();
        $isHousekeeping = $user?->role === User::ROLE_HOUSEKEEPING;

        $roomSummary = $this->roomSummary();
        $totalRooms = array_sum($roomSummary);
        $occupiedRooms = $roomSummary[Room::STATUS_OCCUPIED] ?? 0;

        $grossToday = $isHousekeeping ? 0.0 : (float) Payment::where('status', Payment::STATUS_SUCCESS)
            ->whereRaw('DATE(COALESCE(verified_at, updated_at)) = ?', [$todayStr])
            ->sum('amount');

        $refundToday = $isHousekeeping ? 0.0 : (float) Cancellation::where('refund_status', 'done')
            ->whereRaw('DATE(COALESCE(refund_completed_at, updated_at)) = ?', [$todayStr])
            ->sum('refund_amount');

        $pendingVerifications = $isHousekeeping ? 0 : Payment::where('payment_type', Payment::TYPE_MANUAL)
            ->where('status', Payment::STATUS_PENDING)
            ->count();

        $pendingCancellations = $isHousekeeping ? 0 : Cancellation::where('status', Cancellation::STATUS_PENDING)->count();
        $pendingRefunds = $isHousekeeping ? 0 : Cancellation::where('status', Cancellation::STATUS_APPROVED)
            ->where('refund_eligible', true)
            ->where('refund_status', 'pending')
            ->count();

        $stats = [
            'gross_today' => round($grossToday, 2),
            'refund_today' => round($refundToday, 2),
            'revenue_today' => round($grossToday - $refundToday, 2),
            'occupancy_today' => $totalRooms > 0 ? round($occupiedRooms / $totalRooms * 100, 1) : 0.0,
            'total_rooms' => $totalRooms,
            'occupied_rooms' => $occupiedRooms,
            'checkin_today' => Booking::where('status', Booking::STATUS_CONFIRMED)
                ->whereDate('check_in_date', $today)
                ->count(),
            'checkout_today' => Booking::where('status', Booking::STATUS_CHECKED_IN)
                ->whereDate('check_out_date', $today)
                ->count(),
            'dirty_rooms' => $roomSummary[Room::STATUS_DIRTY] ?? 0,
            'pending_verifications' => $pendingVerifications,
            'pending_cancellations' => $pendingCancellations,
            'pending_refunds' => $pendingRefunds,
            'action_needed' => $pendingVerifications + $pendingCancellations + $pendingRefunds,
        ];

        $revenueTrend = $isHousekeeping ? ['labels' => [], 'values' => []] : $this->revenueTrend();
        $recentBookings = $isHousekeeping ? collect() : Booking::with('details.roomType')->latest()->limit(5)->get();
        $monthSummary = $isHousekeeping ? [] : $reports->summary($today->copy()->startOfMonth(), $today);
        $rankBy = in_array(request()->query('rank_by'), ['revenue', 'orders'], true)
            ? (string) request()->query('rank_by')
            : 'revenue';
        $topRoomTypes = $isHousekeeping ? [] : array_slice(
            $reports->revenueByRoomType($today->copy()->startOfMonth(), $today->copy()->endOfMonth(), $rankBy),
            0,
            4
        );

        return view('admin.dashboard', [
            'stats' => $stats,
            'roomSummary' => $roomSummary,
            'revenueTrend' => $revenueTrend,
            'recentBookings' => $recentBookings,
            'monthSummary' => $monthSummary,
            'topRoomTypes' => $topRoomTypes,
            'rankBy' => $rankBy,
            'pendingCancellations' => $pendingCancellations,
            'isHousekeeping' => $isHousekeeping,
        ]);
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
     * Tren kas bersih 7 hari terakhir: pembayaran sukses dikurangi refund selesai.
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function revenueTrend(): array
    {
        $start = Carbon::today()->subDays(6);
        $startStr = $start->toDateString();

        $inflows = Payment::where('status', Payment::STATUS_SUCCESS)
            ->whereRaw('DATE(COALESCE(verified_at, updated_at)) >= ?', [$startStr])
            ->get(['amount', 'verified_at', 'updated_at'])
            ->groupBy(fn (Payment $payment) => ($payment->verified_at ?? $payment->updated_at)->toDateString())
            ->map(fn ($group) => (float) $group->sum('amount'));

        $refunds = Cancellation::where('refund_status', 'done')
            ->whereRaw('DATE(COALESCE(refund_completed_at, updated_at)) >= ?', [$startStr])
            ->get(['refund_amount', 'refund_completed_at', 'updated_at'])
            ->groupBy(fn (Cancellation $c) => ($c->refund_completed_at ?? $c->updated_at)->toDateString())
            ->map(fn ($group) => (float) $group->sum('refund_amount'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->toDateString();
            $labels[] = $date->translatedFormat('d M');
            $values[] = round((float) ($inflows[$key] ?? 0) - (float) ($refunds[$key] ?? 0), 2);
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
