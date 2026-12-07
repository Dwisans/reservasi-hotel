<?php

namespace Database\Seeders;

use App\Models\RoomType;
use App\Models\SeasonalPrice;
use Illuminate\Database\Seeder;

/**
 * Contoh high season: libur Natal & Tahun Baru.
 * Harga 1.5× tarif weekday agar prioritas high season mudah diuji (Fase 2).
 */
class SeasonalPriceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoomType::all() as $roomType) {
            SeasonalPrice::updateOrCreate(
                [
                    'room_type_id' => $roomType->id,
                    'name' => 'Libur Nataru 2026/2027',
                ],
                [
                    'start_date' => '2026-12-20',
                    'end_date' => '2027-01-05',
                    'price' => (float) $roomType->base_price * 1.5,
                    'priority' => 10,
                ]
            );
        }
    }
}
