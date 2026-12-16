<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/**
 * Unit kamar fisik sesuai 4 kategori (16 kamar, masing-masing 4 kamar per kategori):
 * 1xx = Standard (101–104), 2xx = Deluxe (201–204), 3xx = Family (301–304), 4xx = Suite (401–404).
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $layout = [
            'standard-room' => ['floor' => 1, 'numbers' => ['101', '102', '103', '104']],
            'deluxe-room' => ['floor' => 2, 'numbers' => ['201', '202', '203', '204']],
            'family-room' => ['floor' => 3, 'numbers' => ['301', '302', '303', '304']],
            'suite-room' => ['floor' => 4, 'numbers' => ['401', '402', '403', '404']],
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
