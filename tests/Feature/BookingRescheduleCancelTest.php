<?php

namespace Tests\Feature;

use App\Exceptions\RoomUnavailableException;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Cancellation;
use App\Models\Reschedule;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Reschedule & pembatalan (PRD-Backend.md §3.3, PRD.md §2.3.5).
 * Waktu dipatok 1 Des 2026 agar booking 10–12 Des masih >= H-3.
 */
class BookingRescheduleCancelTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $bookings;

    private User $user;

    private RoomType $roomType;

    private Voucher $voucher;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 10:00:00');

        $this->bookings = app(BookingService::class);

        $this->user = User::factory()->create([
            'email' => 'tamu@test.id', 'phone' => '081200000000', 'role' => User::ROLE_GUEST,
        ]);

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        foreach (['101', '102'] as $number) {
            Room::create([
                'room_type_id' => $this->roomType->id,
                'room_number' => $number, 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
            ]);
        }

        $this->voucher = Voucher::create([
            'code' => 'HEMAT20', 'type' => Voucher::TYPE_FIXED, 'value' => 20000,
            'min_spend' => 0, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'quota' => 5, 'used_count' => 0, 'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_reschedule_berhasil_menghitung_ulang_tarif_dan_selisih(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');

        $oldTotal = (float) $booking->total_amount;

        // 14–16 Des = Senin & Selasa malam (weekday) → 2 × 300rb.
        $updated = $this->bookings->processReschedule(
            $booking, '2026-12-14', '2026-12-16', $this->user->id
        );

        $this->assertSame('2026-12-14', $updated->check_in_date->toDateString());
        $this->assertSame('2026-12-16', $updated->check_out_date->toDateString());
        $this->assertSame(1, $updated->reschedule_count);
        $this->assertSame(2, $updated->total_nights);
        $this->assertSame(600000.0, (float) $updated->subtotal);
        $this->assertSame(60000.0, (float) $updated->tax_amount);
        $this->assertSame(660000.0, (float) $updated->total_amount);
        $this->assertSame(660000.0 - $oldTotal, (float) $updated->reschedules->first()->price_difference);

        // Breakdown tanggal baru tersimpan di rincian.
        $detail = BookingDetail::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('2026-12-14', $detail->price_per_night[0]['date']);
        $this->assertCount(2, $detail->price_per_night);

        $reschedule = Reschedule::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('2026-12-10', $reschedule->old_check_in->toDateString());
        $this->assertSame('2026-12-14', $reschedule->new_check_in->toDateString());
        $this->assertSame($this->user->id, $reschedule->requested_by);
    }

    public function test_reschedule_kedua_kali_ditolak(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');

        $this->bookings->processReschedule($booking, '2026-12-14', '2026-12-15', $this->user->id);

        $this->expectException(InvalidArgumentException::class);

        $this->bookings->processReschedule($booking->refresh(), '2026-12-20', '2026-12-21', $this->user->id);
    }

    public function test_reschedule_kurang_dari_h3_ditolak(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');

        // Deadline = 7 Des 00:00; 9 Des sudah terlambat.
        Carbon::setTestNow('2026-12-09 08:00:00');

        $this->expectException(InvalidArgumentException::class);

        $this->bookings->processReschedule($booking, '2026-12-20', '2026-12-21', $this->user->id);
    }

    public function test_reschedule_hanya_untuk_booking_terkonfirmasi(): void
    {
        $booking = $this->createBooking('2026-12-10', '2026-12-12');

        $this->expectException(InvalidArgumentException::class);

        $this->bookings->processReschedule($booking, '2026-12-20', '2026-12-21', $this->user->id);
    }

    public function test_reschedule_ditolak_bila_kuota_tanggal_baru_penuh(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');

        // Booking lain menghabiskan 2 kamar pada tanggal tujuan.
        $other = User::factory()->create();
        $this->bookings->createBooking($this->bookingData('2026-12-20', '2026-12-21', ['rooms' => 2]), $other->id);

        $this->expectException(RoomUnavailableException::class);

        $this->bookings->processReschedule($booking, '2026-12-20', '2026-12-21', $this->user->id);
    }

    public function test_pembatalan_di_atas_h3_refund_eligible_dan_voucher_dilepas(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12', ['voucher_code' => 'HEMAT20']);
        $this->assertSame(1, $this->voucher->refresh()->used_count);

        $cancelled = $this->bookings->processCancellation($booking, 'Rencana berubah', $this->user->id);

        $this->assertSame(Booking::STATUS_CANCELLED, $cancelled->status);
        $this->assertNull($cancelled->expires_at);

        $this->assertDatabaseHas('cancellations', [
            'booking_id' => $booking->id,
            'reason' => 'Rencana berubah',
            'refund_eligible' => true,
            'refund_status' => 'pending',
        ]);

        // Voucher kembali tersedia & kuota kamar dilepas.
        $this->assertSame(0, $this->voucher->refresh()->used_count);
        $this->assertDatabaseMissing('voucher_usages', ['booking_id' => $booking->id]);

        $available = app(AvailabilityService::class)
            ->checkAvailability($this->roomType->id, '2026-12-10', '2026-12-12');
        $this->assertSame(2, $available);
    }

    public function test_pembatalan_di_bawah_h3_tidak_refund_eligible(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');

        Carbon::setTestNow('2026-12-09 08:00:00');

        $this->bookings->processCancellation($booking, 'Mendadak', $this->user->id);

        $cancellation = Cancellation::where('booking_id', $booking->id)->firstOrFail();

        $this->assertFalse($cancellation->refund_eligible);
        $this->assertNull($cancellation->refund_status);
    }

    public function test_booking_selesai_tidak_bisa_dibatalkan(): void
    {
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');
        $booking->update(['status' => Booking::STATUS_CHECKED_OUT]);

        $this->expectException(InvalidArgumentException::class);

        $this->bookings->processCancellation($booking->refresh(), 'Telat', $this->user->id);
    }

    /** Booking terkonfirmasi + lunas, siap di-reschedule/dibatalkan. */
    private function confirmedBooking(string $in, string $out, array $overrides = []): Booking
    {
        $booking = $this->createBooking($in, $out, $overrides);

        $booking->update([
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'expires_at' => null,
        ]);

        return $booking->refresh();
    }

    private function createBooking(string $in, string $out, array $overrides = []): Booking
    {
        return $this->bookings->createBooking(
            $this->bookingData($in, $out, $overrides),
            $this->user->id
        );
    }

    private function bookingData(string $in, string $out, array $overrides = []): array
    {
        return array_merge([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $in,
            'check_out_date' => $out,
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
