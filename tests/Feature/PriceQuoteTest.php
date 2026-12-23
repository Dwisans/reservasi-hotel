<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Voucher;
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

    public function test_quote_menghitung_voucher_dan_addon(): void
    {
        $addon = Addon::create([
            'name' => 'Breakfast', 'price' => 75000,
            'unit_type' => Addon::UNIT_PER_PERSON, 'is_active' => true,
        ]);

        $voucher = Voucher::create([
            'code' => 'PROMO10', 'type' => Voucher::TYPE_PERCENT, 'value' => 10,
            'min_spend' => 0, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'quota' => 10, 'used_count' => 0, 'is_active' => true,
        ]);

        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $expected = app(PricingService::class)->calculateBookingTotal(
            roomType: $this->roomType,
            checkIn: $checkIn,
            checkOut: $checkOut,
            rooms: 1,
            addonLines: [['addon' => $addon, 'quantity' => 2]],
            voucher: $voucher,
            adults: 2,
        );

        $this->get(route('api.price-quote', [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'rooms' => 1,
            'adults' => 2,
            'voucher_code' => 'promo10',
            'addons' => [$addon->id => 2],
        ]))
            ->assertOk()
            ->assertJsonPath('addon_total', (int) $expected->addonTotal)
            ->assertJsonPath('discount', (int) $expected->discountAmount)
            ->assertJsonPath('total', (int) $expected->totalAmount)
            ->assertJsonPath('voucher.valid', true)
            ->assertJsonPath('voucher.code', 'PROMO10');
    }

    public function test_quote_voucher_tidak_valid_tetap_menampilkan_total(): void
    {
        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $this->get(route('api.price-quote', [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'voucher_code' => 'TIDAKADA',
        ]))
            ->assertOk()
            ->assertJsonPath('discount', 0)
            ->assertJsonPath('voucher.valid', false)
            ->assertJsonPath('voucher.message', 'Kode voucher tidak ditemukan.');
    }

    public function test_quote_menolak_tanggal_tidak_valid(): void
    {
        $date = now()->addDays(3)->toDateString();

        $this->getJson(route('api.price-quote', [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $date,
            'check_out_date' => $date,
        ]))->assertStatus(422)
            ->assertJsonValidationErrors('check_out_date');
    }

    public function test_quote_menolak_tanggal_lampau(): void
    {
        $this->getJson(route('api.price-quote', [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->subDays(3)->toDateString(),
            'check_out_date' => now()->subDay()->toDateString(),
        ]))->assertStatus(422)
            ->assertJsonValidationErrors('check_in_date');
    }
}
