<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

/** Fasilitas dasar yang dipakai di katalog kamar. */
class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            ['name' => 'AC', 'icon' => 'bi bi-snow'],
            ['name' => 'TV', 'icon' => 'bi bi-tv'],
            ['name' => 'Wi-Fi', 'icon' => 'bi bi-wifi'],
            ['name' => 'Water Heater', 'icon' => 'bi bi-droplet'],
            ['name' => 'Bathtub', 'icon' => 'bi bi-bucket'],
            ['name' => 'Balkon', 'icon' => 'bi bi-door-open'],
        ];

        foreach ($amenities as $amenity) {
            Amenity::updateOrCreate(['name' => $amenity['name']], $amenity);
        }
    }
}
