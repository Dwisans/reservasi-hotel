<?php

namespace Tests\Feature;

use App\Exceptions\RoomUnavailableException;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit test irisan tanggal & kuota (PRD-Backend.md §9).
 */
class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $availability;

    private RoomType $roomType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->availability = new AvailabilityService;
        $this->roomType = RoomType::create([
            'name' => 'Standard', 'slug' => 'standard-'.uniqid(),
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 20, 'bed_type' => 'Twin', 'is_active' => true,
        ]);

        foreach (['101', '102'] as $number) {
            Room::create([
                'room_type_id' => $this->roomType->id, 'room_number' => $number,
                'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
            ]);
        }
    }

    public function test_irisan_tanggal_dan_status_aktif(): void
    {
        // Booking 10–12 Des (status confirmed) memakai 1 unit.
        $this->booking('2026-12-10', '2026-12-12');

        $this->assertSame(1, $this->availability->checkAvailability($this->roomType->id, '2026-12-11', '2026-12-13'));
        // Check-out 12 tidak beririsan dengan check-in 12.
        $this->assertSame(2, $this->availability->checkAvailability($this->roomType->id, '2026-12-12', '2026-12-14'));
        $this->assertSame(2, $this->availability->checkAvailability($this->roomType->id, '2026-12-08', '2026-12-10'));
    }

    public function test_booking_batal_atau_expired_tidak_menahan_kuota(): void
    {
        $this->booking('2026-12-10', '2026-12-12', status: Booking::STATUS_CANCELLED);
        $this->booking('2026-12-10', '2026-12-12', status: Booking::STATUS_EXPIRED);

        $this->assertSame(2, $this->availability->checkAvailability($this->roomType->id, '2026-12-10', '2026-12-12'));
    }

    public function test_kamar_maintenance_tidak_dihitung_sebagai_kuota(): void
    {
        Room::create([
            'room_type_id' => $this->roomType->id, 'room_number' => '103',
            'floor' => 1, 'status' => Room::STATUS_MAINTENANCE,
        ]);

        // Hanya dua kamar yang bisa dijual; kamar perbaikan tidak menambah kuota.
        $this->assertSame(2, $this->availability->checkAvailability($this->roomType->id, '2026-12-10', '2026-12-12'));
    }

    public function test_kamar_fisik_yang_sudah_dialokasikan_tidak_tersedia(): void
    {
        $room = Room::where('room_number', '101')->firstOrFail();
        $this->booking('2026-12-10', '2026-12-12', roomId: $room->id);

        $available = $this->availability->getAvailablePhysicalRooms($this->roomType->id, '2026-12-10', '2026-12-12');

        $this->assertCount(1, $available);
        $this->assertSame('102', $available->first()->room_number);
    }

    public function test_validasi_rentang_tanggal(): void
    {
        $this->assertTrue($this->availability->isDateRangeValid(now(), now()->addDay()));
        $this->assertFalse($this->availability->isDateRangeValid(now(), now()));
        $this->assertFalse($this->availability->isDateRangeValid(now()->subDay(), now()->addDay()));
    }

    public function test_kuota_habis_melempar_exception(): void
    {
        $this->booking('2026-12-10', '2026-12-12', quantity: 2);

        $this->expectException(RoomUnavailableException::class);
        $this->availability->lockAndValidateQuota($this->roomType->id, '2026-12-10', '2026-12-12', 1);
    }

    private function booking(
        string $checkIn,
        string $checkOut,
        string $status = Booking::STATUS_CONFIRMED,
        int $quantity = 1,
        ?int $roomId = null
    ): Booking {
        $booking = Booking::create([
            'booking_code' => 'BK-'.strtoupper(uniqid()),
            'customer_name' => 'Tamu Uji', 'customer_email' => 'tamu@uji.test',
            'customer_phone' => '081200000000',
            'check_in_date' => $checkIn, 'check_out_date' => $checkOut,
            'total_nights' => 2, 'adults' => 2, 'children' => 0,
            'status' => $status, 'payment_status' => Booking::PAYMENT_UNPAID,
            'payment_scheme' => Booking::SCHEME_FULL,
            'subtotal' => 600000, 'total_amount' => 600000,
            'expires_at' => now()->addHours(2),
        ]);

        BookingDetail::create([
            'booking_id' => $booking->id,
            'room_type_id' => $this->roomType->id,
            'quantity' => $quantity,
            'room_id' => $roomId,
            'price_per_night' => [['date' => $checkIn, 'type' => 'weekday', 'price' => 300000]],
        ]);

        return $booking;
    }
}
