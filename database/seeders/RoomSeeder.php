<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/**
 * Unit kamar fisik contoh. Nomor kamar mengikuti lantai:
 * 1xx = Standard, 2xx = Deluxe, 3xx = Family, 4xx = Suite.
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $layout = [
            'standard-room' => ['floor' => 1, 'numbers' => ['101', '102', '103', '104', '105']],
            'deluxe-room' => ['floor' => 2, 'numbers' => ['201', '202', '203', '204']],
            'family-room' => ['floor' => 3, 'numbers' => ['301', '302']],
            'suite-room' => ['floor' => 4, 'numbers' => ['401']],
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
