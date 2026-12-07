<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\SeasonalPrice;
use App\Models\Voucher;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Unit test logika harga (PRD-Backend.md §9).
 * Tanggal acuan: 7 Des 2026 = Senin, 11 Des = Jumat, 12 Des = Sabtu.
 */
class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = new PricingService();
    }

    public function test_prioritas_weekday_weekend_dan_high_season(): void
    {
        $roomType = $this->roomType(basePrice: 300000, weekendPrice: 400000);

        // Weekday (Selasa).
        $this->assertSame(300000.0, $this->pricing->calculateNightlyRate($roomType, '2026-12-08'));

        // Weekend: malam Jumat & Sabtu.
        $this->assertSame(400000.0, $this->pricing->calculateNightlyRate($roomType, '2026-12-11'));
        $this->assertSame(400000.0, $this->pricing->calculateNightlyRate($roomType, '2026-12-12'));

        // High season menang atas weekend.
        SeasonalPrice::create([
            'room_type_id' => $roomType->id, 'name' => 'Nataru',
            'start_date' => '2026-12-10', 'end_date' => '2026-12-13',
            'price' => 600000, 'priority' => 5,
        ]);
        $roomType->refresh();

        $this->assertSame(600000.0, $this->pricing->calculateNightlyRate($roomType, '2026-12-11'));
    }

    public function test_periode_season_beririsan_memakai_priority_terbesar(): void
    {
        $roomType = $this->roomType();

        SeasonalPrice::create([
            'room_type_id' => $roomType->id, 'name' => 'Biasa',
            'start_date' => '2026-12-10', 'end_date' => '2026-12-12',
            'price' => 600000, 'priority' => 1,
        ]);
        SeasonalPrice::create([
            'room_type_id' => $roomType->id, 'name' => 'Prioritas',
            'start_date' => '2026-12-11', 'end_date' => '2026-12-12',
            'price' => 700000, 'priority' => 9,
        ]);
        $roomType->refresh();

        $this->assertSame(700000.0, $this->pricing->calculateNightlyRate($roomType, '2026-12-11'));
    }

    public function test_breakdown_per_malam_tidak_menghitung_tanggal_check_out(): void
    {
        $roomType = $this->roomType();

        $breakdown = $this->pricing->getDailyRateBreakdown($roomType, '2026-12-10', '2026-12-13');

        $this->assertCount(3, $breakdown);
        $this->assertSame('2026-12-10', $breakdown[0]['date']);
        $this->assertSame('2026-12-12', $breakdown[2]['date']);
        $this->assertSame('weekend', $breakdown[1]['type']);
    }

    public function test_total_booking_dengan_addon_diskon_pajak_dan_dp(): void
    {
        $roomType = $this->roomType(basePrice: 100000, weekendPrice: 100000);
        $addon = Addon::create([
            'name' => 'Extra Bed', 'price' => 50000,
            'unit_type' => Addon::UNIT_PER_NIGHT, 'is_active' => true,
        ]);
        $voucher = $this->voucher(Voucher::TYPE_FIXED, 20000);

        $result = $this->pricing->calculateBookingTotal(
            roomType: $roomType,
            checkIn: '2026-12-07',
            checkOut: '2026-12-09',
            addonLines: [['addon' => $addon, 'quantity' => 1]],
            voucher: $voucher,
            paymentScheme: Booking::SCHEME_DP,
        );

        $this->assertSame(200000.0, $result->subtotal);      // 2 malam × 100rb
        $this->assertSame(100000.0, $result->addonTotal);    // per_night × 2 malam
        $this->assertSame(20000.0, $result->discountAmount);
        $this->assertSame(28000.0, $result->taxAmount);      // 10% × 280rb
        $this->assertSame(308000.0, $result->totalAmount);
        $this->assertSame(154000.0, $result->dpAmount);
        $this->assertSame(154000.0, $result->remainingAmount);
    }

    public function test_voucher_persen_dibatasi_max_discount(): void
    {
        $voucher = $this->voucher(Voucher::TYPE_PERCENT, 10, maxDiscount: 50000);

        $this->assertSame(50000.0, $this->pricing->applyVoucher($voucher, 1000000));
    }

    public function test_voucher_tidak_valid_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->applyVoucher($this->voucher(Voucher::TYPE_FIXED, 10000, endDate: '2026-01-01'), 500000);
    }

    public function test_voucher_kuota_habis_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->applyVoucher($this->voucher(Voucher::TYPE_FIXED, 10000, quota: 5, usedCount: 5), 500000);
    }

    private function roomType(float $basePrice = 300000, float $weekendPrice = 400000): RoomType
    {
        return RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe-'.uniqid(),
            'base_price' => $basePrice, 'weekend_price' => $weekendPrice,
            'capacity' => 2, 'size' => 28, 'bed_type' => 'King', 'is_active' => true,
        ]);
    }

    private function voucher(
        string $type,
        float $value,
        ?float $maxDiscount = null,
        int $minSpend = 0,
        ?int $quota = null,
        int $usedCount = 0,
        string $endDate = '2026-12-31'
    ): Voucher {
        return Voucher::create([
            'code' => strtoupper(uniqid('VC')), 'type' => $type, 'value' => $value,
            'min_spend' => $minSpend, 'max_discount' => $maxDiscount,
            'start_date' => '2026-01-01', 'end_date' => $endDate,
            'quota' => $quota, 'used_count' => $usedCount, 'is_active' => true,
        ]);
    }
}
