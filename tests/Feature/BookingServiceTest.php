<?php

namespace Tests\Feature;

use App\Exceptions\RoomUnavailableException;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test BookingService (PRD-Backend.md §3.3, §9).
 * Tanggal acuan: 10 Des 2026 = Kamis, 11 Des = Jumat (weekend).
 */
class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $bookings;
    private User $user;
    private RoomType $roomType;
    private Addon $addon;
    private Voucher $voucher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bookings = app(BookingService::class);

        $this->user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@test.id',
            'phone' => '081200000000',
            'role' => User::ROLE_GUEST,
        ]);

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        foreach (['101', '102'] as $number) {
            Room::create([
                'room_type_id' => $this->roomType->id,
                'room_number' => $number,
                'floor' => 1,
                'status' => Room::STATUS_AVAILABLE,
            ]);
        }

        $this->addon = Addon::create([
            'name' => 'Extra Bed', 'price' => 50000,
            'unit_type' => Addon::UNIT_PER_NIGHT, 'is_active' => true,
        ]);

        $this->voucher = Voucher::create([
            'code' => 'HEMAT20', 'type' => Voucher::TYPE_FIXED, 'value' => 20000,
            'min_spend' => 0, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'quota' => 5, 'used_count' => 0, 'is_active' => true,
        ]);
    }

    public function test_membuat_booking_lengkap_dengan_addon_dan_voucher(): void
    {
        $booking = $this->bookings->createBooking($this->bookingData([
            'addons' => [$this->addon->id => 1],
            'voucher_code' => 'hemat20',
        ]), $this->user->id);

        // 2 malam: Kamis 300rb + Jumat 400rb = 700rb; add-on 2×50rb; diskon 20rb; pajak 10%.
        $this->assertSame(700000.0, (float) $booking->subtotal);
        $this->assertSame(100000.0, (float) $booking->addon_total);
        $this->assertSame(20000.0, (float) $booking->discount_amount);
        $this->assertSame(78000.0, (float) $booking->tax_amount);
        $this->assertSame(858000.0, (float) $booking->total_amount);

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
        $this->assertSame(Booking::PAYMENT_UNPAID, $booking->payment_status);
        $this->assertSame(2, $booking->total_nights);
        $this->assertMatchesRegularExpression('/^BK-\d{8}-[A-Z0-9]{4}$/', $booking->booking_code);
        $this->assertTrue($booking->expires_at->between(now()->addMinutes(119), now()->addMinutes(121)));

        // Rincian & add-on tersimpan.
        $detail = BookingDetail::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(1, $detail->quantity);
        $this->assertCount(2, $detail->price_per_night);
        $this->assertCount(1, $booking->addons);

        // Voucher terpakai & kuota bertambah.
        $this->assertSame(1, $this->voucher->refresh()->used_count);
        $this->assertDatabaseHas('voucher_usages', ['booking_id' => $booking->id, 'discount_applied' => 20000]);

        // Timeline status awal tercatat.
        $this->assertDatabaseHas('booking_status_logs', [
            'booking_id' => $booking->id,
            'old_status' => null,
            'new_status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
    }

    public function test_voucher_tidak_dikenal_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->bookings->createBooking($this->bookingData(['voucher_code' => 'TIDAKADA']), $this->user->id);
    }

    public function test_tidak_bisa_overbooking(): void
    {
        // Dua kamar fisik dipesan sekaligus.
        $this->bookings->createBooking($this->bookingData(['rooms' => 2]), $this->user->id);

        // Percobaan berikutnya pada tanggal yang sama harus ditolak.
        $this->expectException(RoomUnavailableException::class);
        $this->bookings->createBooking($this->bookingData(['rooms' => 1]), $this->user->id);
    }

    public function test_command_auto_expire_melepas_kuota_dan_voucher(): void
    {
        $booking = $this->bookings->createBooking($this->bookingData([
            'voucher_code' => 'HEMAT20',
        ]), $this->user->id);

        // Lewatkan batas bayar.
        $booking->update(['expires_at' => now()->subMinute()]);

        $this->artisan('booking:auto-expire')->assertSuccessful();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_EXPIRED, $booking->status);
        $this->assertSame(0, $this->voucher->refresh()->used_count);
        $this->assertDatabaseMissing('voucher_usages', ['booking_id' => $booking->id]);

        // Kuota kamar kembali (2 unit).
        $available = app(AvailabilityService::class)
            ->checkAvailability($this->roomType->id, '2026-12-10', '2026-12-12');
        $this->assertSame(2, $available);
    }

    public function test_walk_in_langsung_checked_in_dan_kamar_ditempati(): void
    {
        $room = Room::where('room_number', '101')->firstOrFail();

        $booking = $this->bookings->createWalkInBooking([
            'room_type_id' => $this->roomType->id,
            'room_id' => $room->id,
            'customer_name' => 'Tamu Walk In',
            'customer_email' => 'walkin@hotel.local',
            'customer_phone' => '081299999999',
            'identity_type' => 'ktp',
            'identity_number' => '3273000000000001',
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'adults' => 1,
            'children' => 0,
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);

        $this->assertNull($booking->user_id);
        $this->assertSame(Booking::STATUS_CHECKED_IN, $booking->status);
        $this->assertNull($booking->expires_at);
        $this->assertSame($room->id, $booking->details->first()->room_id);
        $this->assertSame(Room::STATUS_OCCUPIED, $room->refresh()->status);
    }

    public function test_walk_in_ke_kamar_tidak_available_ditolak(): void
    {
        $room = Room::where('room_number', '101')->firstOrFail();
        $room->update(['status' => Room::STATUS_DIRTY]);

        $this->expectException(RoomUnavailableException::class);

        $this->bookings->createWalkInBooking([
            'room_type_id' => $this->roomType->id,
            'room_id' => $room->id,
            'customer_name' => 'Tamu Walk In',
            'customer_email' => 'walkin@hotel.local',
            'customer_phone' => '081299999999',
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'adults' => 1,
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);
    }

    /** @return array<string, mixed> */
    private function bookingData(array $overrides = []): array
    {
        return array_merge([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => $this->user->name,
            'customer_email' => $this->user->email,
            'customer_phone' => $this->user->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
            'addons' => [],
            'voucher_code' => null,
        ], $overrides);
    }
}
