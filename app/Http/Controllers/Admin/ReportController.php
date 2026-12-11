<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/** Laporan & analitik + ekspor Excel/PDF (route #48–#50, PRD-Frontend.md §5.9). */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        [$from, $to, $roomTypeId] = $this->filters($request);

        $summary = $this->reports->summary($from, $to, $roomTypeId);
        $daily = $this->reports->dailyRevenue($from, $to, $roomTypeId);
        $occupancy = $this->reports->occupancyRate($from, $to, $roomTypeId);
        $byRoomType = $this->reports->revenueByRoomType($from, $to);

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'roomTypeId' => $roomTypeId,
            'roomTypes' => RoomType::orderBy('name')->get(),
            'summary' => $summary,
            'daily' => $daily,
            'occupancy' => $occupancy,
            'byRoomType' => $byRoomType,
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$from, $to, $roomTypeId] = $this->filters($request);

        return Excel::download(
            new ReportExport($this->exportRows($from, $to, $roomTypeId)),
            $this->filename($from, $to, 'xlsx')
        );
    }

    public function exportPdf(Request $request): Response
    {
        [$from, $to, $roomTypeId] = $this->filters($request);

        $report = $this->reports->forExport($from, $to, $roomTypeId);
        $report['rows'] = $this->exportRows($from, $to, $roomTypeId);

        return Pdf::loadView('admin.reports.pdf', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'roomTypeId' => $roomTypeId,
        ])->setPaper('a4', 'landscape')->download($this->filename($from, $to, 'pdf'));
    }

    /** @return array{0: Carbon, 1: Carbon, 2: ?int} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'room_type_id' => ['nullable', 'integer', 'exists:room_types,id'],
        ]);

        $from = Carbon::parse($data['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($data['to'] ?? now()->toDateString())->startOfDay();

        if ($to->lt($from)) {
            $to = $from->copy();
        }

        return [$from, $to, isset($data['room_type_id']) ? (int) $data['room_type_id'] : null];
    }

    /**
     * Baris identik untuk Excel & PDF agar angka kedua ekspor sama.
     *
     * @return array<int, array<int, string|float|int|null>>
     */
    private function exportRows(Carbon $from, Carbon $to, ?int $roomTypeId): array
    {
        $report = $this->reports->forExport($from, $to, $roomTypeId);

        $rows = [
            ['Laporan Hotel Nusantara'],
            ['Periode', $from->format('d/m/Y').' - '.$to->format('d/m/Y')],
            ['Tipe kamar', $report['room_type'] ?? 'Semua tipe'],
            [],
            ['Ringkasan'],
            ['Total Pendapatan (Rp)', $report['summary']['revenue']],
            ['Jumlah Reservasi', $report['summary']['bookings']],
            ['Okupansi Rata-rata (%)', $report['summary']['occupancy']],
            ['Rata-rata Lama Menginap (malam)', $report['summary']['avg_nights']],
            [],
            ['Pendapatan Harian'],
            ['Tanggal', 'Pendapatan (Rp)', 'Reservasi'],
        ];

        foreach ($report['daily'] as $row) {
            $rows[] = [$row['date'], $row['revenue'], $row['bookings']];
        }

        $rows[] = [];
        $rows[] = ['Pendapatan per Tipe Kamar'];
        $rows[] = ['Tipe Kamar', 'Pendapatan (Rp)', 'Kamar Terjual (malam)', 'Reservasi'];

        foreach ($report['by_room_type'] as $row) {
            $rows[] = [$row['room_type'], $row['revenue'], $row['room_nights'], $row['bookings']];
        }

        return $rows;
    }

    private function filename(Carbon $from, Carbon $to, string $extension): string
    {
        return 'laporan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.'.$extension;
    }
}
