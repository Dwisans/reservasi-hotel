<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

/**
 * Fasilitas dasar yang dipakai di katalog kamar.
 * Menggunakan kelas FontAwesome (`fas fa-*`) agar tampil konsisten di Landing & Admin.
 */
class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            ['name' => 'AC', 'icon' => 'fas fa-snowflake'],
            ['name' => 'TV', 'icon' => 'fas fa-tv'],
            ['name' => 'Wi-Fi', 'icon' => 'fas fa-wifi'],
            ['name' => 'Water Heater', 'icon' => 'fas fa-shower'],
            ['name' => 'Bathtub', 'icon' => 'fas fa-bath'],
            ['name' => 'Balkon', 'icon' => 'fas fa-door-open'],
        ];

        foreach ($amenities as $amenity) {
            Amenity::updateOrCreate(['name' => $amenity['name']], $amenity);
        }
    }
}
