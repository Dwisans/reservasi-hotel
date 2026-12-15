<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/**
 * Unit kamar fisik sesuai koleksi foto hotel (17 kamar):
 * 1xx = Standard (5), 2xx = Deluxe (5), 3xx = Family (5), 4xx = Suite (2).
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $layout = [
            'standard-room' => ['floor' => 1, 'numbers' => ['101', '102', '103', '104', '105']],
            'deluxe-room' => ['floor' => 2, 'numbers' => ['201', '202', '203', '204', '205']],
            'family-room' => ['floor' => 3, 'numbers' => ['301', '302', '303', '304', '305']],
            'suite-room' => ['floor' => 4, 'numbers' => ['401', '402']],
        ];

        foreach ($layout as $slug => $group) {
            $roomType = RoomType::where('slug', $slug)->firstOrFail();

            foreach ($group['numbers'] as $number) {
                Room::updateOrCreate(
                    ['room_number' => $number],
                    [
                        'room_type_id' => $roomType->id,
                        'floor' => $group['floor'],
                        'status' => Room::STATUS_AVAILABLE,
                    ]
                );
            }
        }
    }
}
