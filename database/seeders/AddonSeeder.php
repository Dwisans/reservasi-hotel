<?php

namespace Database\Seeders;

use App\Models\Addon;
use Illuminate\Database\Seeder;

/** Layanan tambahan sesuai PRD-Frontend §4.4 (Extra Bed, Breakfast, Airport Pickup). */
class AddonSeeder extends Seeder
{
    public function run(): void
    {
        $addons = [
            ['name' => 'Extra Bed', 'price' => 150000, 'unit_type' => Addon::UNIT_PER_NIGHT],
            ['name' => 'Breakfast', 'price' => 75000, 'unit_type' => Addon::UNIT_PER_PERSON],
            ['name' => 'Airport Pickup', 'price' => 250000, 'unit_type' => Addon::UNIT_FIXED],
        ];

        foreach ($addons as $addon) {
            Addon::updateOrCreate(['name' => $addon['name']], $addon + ['is_active' => true]);
        }
    }
}
