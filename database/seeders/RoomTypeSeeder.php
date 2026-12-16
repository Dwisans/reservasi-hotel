<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use Illuminate\Database\Seeder;

/**
 * Tipe kamar contoh + fasilitasnya.
 * Harga memakai angka realistis agar perhitungan PricingService mudah diuji.
 */
class RoomTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Standard Room', 'slug' => 'standard-room',
                'description' => 'Kamar nyaman untuk 2 tamu dengan fasilitas dasar.',
                'base_price' => 350000, 'weekend_price' => 425000,
                'capacity' => 2, 'size' => 20, 'bed_type' => 'Twin',
                'amenities' => ['AC', 'TV', 'Wi-Fi'],
            ],
            [
                'name' => 'Deluxe Room', 'slug' => 'deluxe-room',
                'description' => 'Kamar lebih luas dengan tempat tidur King.',
                'base_price' => 500000, 'weekend_price' => 625000,
                'capacity' => 2, 'size' => 28, 'bed_type' => 'King',
                'amenities' => ['AC', 'TV', 'Wi-Fi', 'Water Heater'],
            ],
            [
                'name' => 'Family Room', 'slug' => 'family-room',
                'description' => 'Cocok untuk keluarga hingga 4 orang.',
                'base_price' => 750000, 'weekend_price' => 900000,
                'capacity' => 4, 'size' => 40, 'bed_type' => 'Twin',
                'amenities' => ['AC', 'TV', 'Wi-Fi', 'Water Heater', 'Balkon'],
            ],
            [
                'name' => 'Suite Room', 'slug' => 'suite-room',
                'description' => 'Kamar premium dengan bathtub dan ruang tamu.',
                'base_price' => 1200000, 'weekend_price' => 1500000,
                'capacity' => 3, 'size' => 55, 'bed_type' => 'King',
                'amenities' => ['AC', 'TV', 'Wi-Fi', 'Water Heater', 'Bathtub', 'Balkon'],
            ],
        ];

        foreach ($types as $type) {
            $amenities = $type['amenities'];
            unset($type['amenities']);

            $roomType = RoomType::updateOrCreate(['slug' => $type['slug']], $type + ['is_active' => true]);

            // sync() = idempoten: hasil akhir selalu sama walau seeder diulang.
            $roomType->amenities()->sync(
                Amenity::whereIn('name', $amenities)->pluck('id')
            );

            $this->seedRoomImages($roomType);
        }
    }

    private function seedRoomImages(RoomType $roomType): void
    {
        $hasPrimary = $roomType->images()->where('is_primary', true)->exists();
        $sortBase = (int) $roomType->images()->max('sort_order');
        $order = $sortBase > 0 ? $sortBase + 1 : 0;

        foreach ([1, 2] as $unitNo) {
            foreach (['utama', 'balkon', 'mandi', 'masuk'] as $area) {
                $relPath = "landing/images/hotel/{$roomType->slug}/kamar-{$unitNo}-{$area}.webp";
                if (! file_exists(public_path($relPath))) {
                    continue;
                }

                $created = RoomTypeImage::firstOrCreate(
                    [
                        'room_type_id' => $roomType->id,
                        'image_path' => $relPath,
                    ],
                    [
                        'is_primary' => ! $hasPrimary,
                        'sort_order' => $order++,
                    ]
                );

                if ($created->is_primary) {
                    $hasPrimary = true;
                }
            }
        }
    }
}
