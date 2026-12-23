<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kontrak endpoint JSON availability harus sama dengan docs/KONTRAK-DATA.md §9.1.
 */
class AvailabilityEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_mengembalikan_sisa_kuota(): void
    {
        $roomType = RoomType::create([
            'name' => 'Standard', 'slug' => 'standard',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 20, 'bed_type' => 'Twin', 'is_active' => true,
        ]);

        foreach (['101', '102', '103'] as $number) {
            Room::create([
                'room_type_id' => $roomType->id, 'room_number' => $number,
                'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
            ]);
        }

        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $this->getJson('/api/availability?'.http_build_query([
            'room_type_id' => $roomType->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
        ]))
            ->assertOk()
            ->assertExactJson([
                'room_type_id' => $roomType->id,
                'available' => 3,
                'is_available' => true,
            ]);
    }

    public function test_tanggal_tidak_valid_ditolak(): void
    {
        $date = now()->addDays(3)->toDateString();

        $this->getJson('/api/availability?'.http_build_query([
            'room_type_id' => 1,
            'check_in_date' => $date,
            'check_out_date' => $date,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('check_out_date');
    }

    public function test_tanggal_lampau_ditolak(): void
    {
        $roomType = RoomType::create([
            'name' => 'Standard', 'slug' => 'standard',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 20, 'bed_type' => 'Twin', 'is_active' => true,
        ]);

        $this->getJson('/api/availability?'.http_build_query([
            'room_type_id' => $roomType->id,
            'check_in_date' => now()->subDays(3)->toDateString(),
            'check_out_date' => now()->subDay()->toDateString(),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('check_in_date');
    }
}
