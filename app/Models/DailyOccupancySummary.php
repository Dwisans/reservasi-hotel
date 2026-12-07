<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Agregasi harian untuk laporan; diisi command `report:daily-summary`. */
class DailyOccupancySummary extends Model
{
    protected $fillable = ['date', 'rooms_sold', 'rooms_available', 'occupancy_rate', 'revenue'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'rooms_sold' => 'integer',
            'rooms_available' => 'integer',
            'occupancy_rate' => 'decimal:2',
            'revenue' => 'decimal:2',
        ];
    }
}
