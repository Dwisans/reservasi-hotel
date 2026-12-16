<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Urutan penting: master kamar sebelum unit kamar & tarif musiman.
 * Semua seeder idempoten (ALUR-KERJA §7.5).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AmenitySeeder::class,
            RoomTypeSeeder::class,
            RoomSeeder::class,
            AddonSeeder::class,
            SeasonalPriceSeeder::class,
            VoucherSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
