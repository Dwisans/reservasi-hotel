<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomType;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kontrak GET /api/price-quote (estimasi harga reschedule). */
class PriceQuoteTest extends TestCase
{
    use RefreshDatabase;

    private RoomType $roomType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '101', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);
        Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '102', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);
    }

    public function test_quote_memakai_harga_pricing_service(): void
    {
        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $expected = app(PricingService::class)->calculateBookingTotal(
            roomType: $this->roomType,
            checkIn: $checkIn,
            checkOut: $checkOut,
            rooms: 1,
        );

        $this->get(route('api.price-quote', [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'rooms' => 1,
            'adults' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('nights', 2)
            ->assertJsonPath('total', (int) $expected->totalAmount)
            ->assertJsonPath('available', 2);
    }

    public function test_quote_menolak_tanggal_tidak_valid(): void
    {
        $this->getJson(route('api.price-quote', [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-10',
        ]))->assertStatus(422);
    }
}
