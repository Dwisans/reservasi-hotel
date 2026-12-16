<?php

namespace Database\Seeders;

use App\Models\Review;
use Illuminate\Database\Seeder;

/**
 * Mengisi ulasan dummy tamu awal untuk beranda The Manuk (idempoten).
 */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'guest_name' => 'Andi Pratama',
                'stay_info' => 'Suite Room',
                'rating' => 5,
                'comment' => 'Kamar Suite sangat luas, bersih, dan tenang. Kolam renang outdoor dan area kafenya nyaman untuk bersantai bersama keluarga.',
                'days_ago' => 14,
            ],
            [
                'guest_name' => 'Siti Rahmawati',
                'stay_info' => 'Deluxe Room',
                'rating' => 5,
                'comment' => 'Proses check-in cepat dan ramah oleh resepsionis 24 jam. Wi-Fi kencang di seluruh ruangan, cocok sekali untuk perjalanan dinas.',
                'days_ago' => 10,
            ],
            [
                'guest_name' => 'Budi Santoso',
                'stay_info' => 'Family Room',
                'rating' => 5,
                'comment' => 'Menginap 2 malam di Family Room bersama anak-anak. Kamar rapi, AC dingin, parkir luas dan aman dengan penjagaan 24 jam.',
                'days_ago' => 7,
            ],
            [
                'guest_name' => 'Dewi Lestari',
                'stay_info' => 'Standard Room',
                'rating' => 4,
                'comment' => 'Harga transparan sesuai yang tertera di website tanpa biaya tersembunyi. Lokasi strategis di pusat kota dan suasana lounge sangat estetik.',
                'days_ago' => 4,
            ],
            [
                'guest_name' => 'Rizky Mahendra',
                'stay_info' => 'Deluxe Room',
                'rating' => 5,
                'comment' => 'Fasilitas indoor dan outdoor terawat dengan baik, mulai dari fitness center hingga area santai terbuka. Pasti kembali lagi ke The Manuk.',
                'days_ago' => 2,
            ],
        ];

        foreach ($items as $item) {
            $review = Review::updateOrCreate(
                [
                    'booking_id' => null,
                    'guest_name' => $item['guest_name'],
                ],
                [
                    'user_id' => null,
                    'stay_info' => $item['stay_info'],
                    'rating' => $item['rating'],
                    'comment' => $item['comment'],
                    'is_published' => true,
                ]
            );

            $review->forceFill([
                'created_at' => now()->subDays($item['days_ago']),
                'updated_at' => now()->subDays($item['days_ago']),
            ])->saveQuietly();
        }
    }
}
