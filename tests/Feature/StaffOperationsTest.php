<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Test operasional Fase 5: check-in, check-out, verifikasi bayar manual,
 * dan transisi status housekeeping (docs/TUGAS.md §3 Fase 5).
 */
class StaffOperationsTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $bookings;
    private PaymentService $payments;
    private User $receptionist;
    private User $housekeeping;
    private RoomType $roomType;
    private Room $room101;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bookings = app(BookingService::class);
        $this->payments = app(PaymentService::class);

        $this->receptionist = User::factory()->create(['role' => User::ROLE_RECEPTIONIST]);
        $this->housekeeping = User::factory()->create(['role' => User::ROLE_HOUSEKEEPING]);

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        $this->room101 = Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '101', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);
    }

    private function confirmedBooking(array $overrides = []): Booking
    {
        $booking = $this->bookings->createBooking(array_merge([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'rooms' => 1,
            'adults' => 1,
            'children' => 0,
            'customer_name' => 'Tamu Uji',
            'customer_email' => 'tamu@uji.test',
            'customer_phone' => '081200000001',
            'payment_scheme' => Booking::SCHEME_FULL,
        ], $overrides));

        $booking->update([
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'expires_at' => null,
        ]);

        return $booking->fresh();
    }

    public function test_check_in_mengalokasikan_kamar_dan_set_occupied(): void
    {
        $booking = $this->confirmedBooking();

        $result = $this->bookings->checkIn($booking, $this->room101, [
            'identity_type' => 'ktp',
            'identity_number' => '3171000000000001',
        ], $this->receptionist->id);

        $this->assertSame(Booking::STATUS_CHECKED_IN, $result->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room101->fresh()->status);
        $this->assertSame($this->room101->id, $result->details->first()->room_id);
        $this->assertSame('3171000000000001', $result->identity_number);
    }

    public function test_check_in_kamar_dirty_ditolak(): void
    {
        $booking = $this->confirmedBooking();
        $this->room101->update(['status' => Room::STATUS_DIRTY]);

        $this->expectException(InvalidArgumentException::class);

        $this->bookings->checkIn($booking, $this->room101, [], $this->receptionist->id);
    }

    public function test_check_out_menambah_biaya_dan_set_kamar_dirty(): void
    {
        $booking = $this->confirmedBooking();
        $booking = $this->bookings->checkIn($booking, $this->room101, [], $this->receptionist->id);

        $result = $this->bookings->checkOut($booking, [
            ['description' => 'Minibar', 'amount' => 50000],
            ['description' => 'Late check-out', 'amount' => 25000],
        ], Payment::METHOD_CASH, $this->receptionist->id);

        $this->assertSame(Booking::STATUS_CHECKED_OUT, $result->status);
        $this->assertSame(Booking::PAYMENT_PAID, $result->payment_status);
        $this->assertSame(Room::STATUS_DIRTY, $this->room101->fresh()->status);
        $this->assertSame(2, $result->extraCharges->count());
        $this->assertEquals((float) $booking->total_amount + 75000, (float) $result->total_amount);
        $this->assertSame(0.0, (float) $result->remaining_amount);
    }

    public function test_verifikasi_pembayaran_manual_disetujui(): void
    {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'rooms' => 1,
            'customer_name' => 'Tamu Uji',
            'customer_email' => 'tamu@uji.test',
            'customer_phone' => '081200000001',
            'payment_scheme' => Booking::SCHEME_DP,
        ]);

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_TRANSFER,
            'amount' => $booking->dp_amount,
            'status' => Payment::STATUS_PENDING,
        ]);
        $booking->update(['status' => Booking::STATUS_WAITING_VERIFICATION]);

        $result = $this->payments->verifyManualPayment($payment, 'approve', null, $this->receptionist->id);

        $this->assertSame(Payment::STATUS_SUCCESS, $result->status);
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->fresh()->status);
        $this->assertSame(Booking::PAYMENT_DP_PAID, $booking->fresh()->payment_status);
    }

    public function test_verifikasi_pembayaran_manual_ditolak_mengembalikan_pending(): void
    {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'rooms' => 1,
            'customer_name' => 'Tamu Uji',
            'customer_email' => 'tamu@uji.test',
            'customer_phone' => '081200000001',
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_TRANSFER,
            'amount' => $booking->total_amount,
            'status' => Payment::STATUS_PENDING,
        ]);
        $booking->update(['status' => Booking::STATUS_WAITING_VERIFICATION]);

        $result = $this->payments->verifyManualPayment($payment, 'reject', 'Bukti tidak jelas', $this->receptionist->id);

        $this->assertSame(Payment::STATUS_REJECTED, $result->status);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);
    }

    public function test_housekeeping_transisi_sah_dan_ilegal_409(): void
    {
        $this->room101->update(['status' => Room::STATUS_DIRTY]);

        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), ['status' => Room::STATUS_CLEANING])
            ->assertOk()
            ->assertJsonPath('room.status', Room::STATUS_CLEANING);

        // cleaning → available sah.
        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), ['status' => Room::STATUS_AVAILABLE])
            ->assertOk();

        // available → cleaning tidak sah (harus lewat dirty dulu) → 409.
        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), ['status' => Room::STATUS_CLEANING])
            ->assertStatus(409);
    }

    public function test_walk_in_langsung_check_in(): void
    {
        $response = $this->actingAs($this->receptionist)->post(route('staff.walk-in.store'), [
            'room_type_id' => $this->roomType->id,
            'room_id' => $this->room101->id,
            'customer_name' => 'Tamu Walk In',
            'customer_phone' => '081200000009',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'adults' => 1,
            'children' => 0,
            'payment_scheme' => Booking::SCHEME_FULL,
            'payment_method' => Payment::METHOD_CASH,
            'check_in_now' => true,
        ]);

        $response->assertRedirect(route('staff.front-desk.index'));

        $booking = Booking::where('customer_name', 'Tamu Walk In')->firstOrFail();
        $this->assertSame(Booking::STATUS_CHECKED_IN, $booking->status);
        $this->assertNull($booking->user_id);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room101->fresh()->status);
        $this->assertSame(1, $booking->payments()->where('status', Payment::STATUS_SUCCESS)->count());
    }

    public function test_tamu_biasa_tidak_bisa_akses_panel_staf(): void
    {
        $guest = User::factory()->create(['role' => User::ROLE_GUEST]);

        $this->actingAs($guest)->get(route('staff.front-desk.index'))->assertForbidden();
        $this->actingAs($guest)->get(route('staff.tape-chart'))->assertForbidden();
        $this->actingAs($guest)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_tape_chart_menampilkan_booking_belum_dialokasikan(): void
    {
        $booking = $this->confirmedBooking([
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs($this->receptionist)
            ->get(route('staff.tape-chart', ['start_date' => now()->toDateString()]))
            ->assertOk();

        $unassigned = $response->viewData('unassigned');

        $this->assertArrayHasKey($this->roomType->id, $unassigned);
        $this->assertSame($booking->id, $unassigned[$this->roomType->id][now()->toDateString()][0]->id);
        $response->assertSee('Belum Dialokasikan');
    }

    public function test_tape_chart_menampilkan_booking_setelah_check_in(): void
    {
        $booking = $this->confirmedBooking([
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
        ]);

        $this->bookings->checkIn($booking, $this->room101, [], $this->receptionist->id);

        $response = $this->actingAs($this->receptionist)
            ->get(route('staff.tape-chart', ['start_date' => now()->toDateString()]))
            ->assertOk();

        $cells = $response->viewData('cells');

        $this->assertSame($booking->id, $cells[$this->room101->id][now()->toDateString()]->id);
    }

    public function test_front_desk_bisa_memilih_tanggal_check_in(): void
    {
        $booking = $this->confirmedBooking([
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(6)->toDateString(),
        ]);

        // Default (hari ini) tidak memuat booking tersebut.
        $this->actingAs($this->receptionist)
            ->get(route('staff.front-desk.index'))
            ->assertOk()
            ->assertViewHas('checkIns', fn ($checkIns) => $checkIns->isEmpty());

        // Memilih tanggal check-in booking menampilkannya.
        $this->actingAs($this->receptionist)
            ->get(route('staff.front-desk.index', ['date' => $booking->check_in_date->toDateString()]))
            ->assertOk()
            ->assertViewHas('checkIns', fn ($checkIns) => $checkIns->contains('id', $booking->id));
    }

    public function test_bukti_pembayaran_hanya_untuk_staf(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'rooms' => 1,
            'customer_name' => 'Tamu Bukti',
            'customer_email' => 'bukti@uji.test',
            'customer_phone' => '081200000002',
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_TRANSFER,
            'amount' => $booking->total_amount,
            'proof_file' => 'payment-proofs/bukti.jpg',
            'status' => Payment::STATUS_PENDING,
        ]);

        \Illuminate\Support\Facades\Storage::disk('local')->put('payment-proofs/bukti.jpg', 'isi');

        $guest = User::factory()->create(['role' => User::ROLE_GUEST]);

        $this->actingAs($guest)->get(route('staff.payments.proof', $payment))->assertForbidden();
        $this->actingAs($this->receptionist)->get(route('staff.payments.proof', $payment))->assertOk();
    }

    public function test_housekeeping_laporan_kerusakan_menyimpan_dan_membersihkan_catatan_kamar(): void
    {
        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), [
                'status' => Room::STATUS_MAINTENANCE,
                'notes' => 'AC tidak dingin',
            ])
            ->assertOk();

        $this->room101->refresh();
        $this->assertSame(Room::STATUS_MAINTENANCE, $this->room101->status);
        $this->assertSame('AC tidak dingin', $this->room101->notes);

        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), [
                'status' => Room::STATUS_AVAILABLE,
            ])
            ->assertOk();

        $this->room101->refresh();
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room101->status);
        $this->assertNull($this->room101->notes);
    }

    public function test_papan_housekeeping_menghitung_checkin_dan_checkout_hari_ini(): void
    {
        $booking = $this->confirmedBooking([
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
        ]);

        $this->bookings->checkIn($booking, $this->room101, [], $this->receptionist->id);

        $response = $this->actingAs($this->housekeeping)
            ->get(route('staff.housekeeping.index'))
            ->assertOk();

        $checkInToday = $response->viewData('checkInToday');
        $this->assertArrayHasKey($this->room101->id, $checkInToday);
        $this->assertCount(1, $checkInToday[$this->room101->id]);
    }
}
