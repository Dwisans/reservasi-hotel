<?php

namespace App\Console\Commands;

use App\Models\DailyOccupancySummary;
use App\Services\ReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Agregasi pendapatan & okupansi harian ke `daily_occupancy_summaries`.
 * Dijadwalkan setiap hari 00.05 untuk hari sebelumnya (PRD-Backend.md §5.2).
 */
class GenerateDailySummary extends Command
{
    protected $signature = 'report:daily-summary {--date= : Tanggal yang diagregasi (Y-m-d)}';

    protected $description = 'Simpan ringkasan pendapatan & okupansi harian';

    public function handle(ReportService $reports): int
    {
        $date = Carbon::parse($this->option('date') ?? now()->subDay()->toDateString())->startOfDay();

        $revenue = $reports->dailyRevenue($date, $date)[0] ?? ['revenue' => 0.0];
        $occupancy = $reports->occupancyRate($date, $date);

        DailyOccupancySummary::updateOrCreate(
            ['date' => $date->toDateString()],
            [
                'rooms_sold' => $occupancy['sold_nights'],
                'rooms_available' => $occupancy['available_nights'],
                'occupancy_rate' => $occupancy['average'],
                'revenue' => $revenue['revenue'],
            ]
        );

        $this->info('Ringkasan '.$date->toDateString().' disimpan (pendapatan Rp '.number_format($revenue['revenue'], 0, ',', '.').').');

        return self::SUCCESS;
    }
}
