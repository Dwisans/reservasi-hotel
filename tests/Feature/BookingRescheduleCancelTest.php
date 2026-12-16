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

    public function test_reschedule_tidak_memakai_kamar_yang_sudah_dipesan_dan_beralih_ke_unit_kosong(): void
    {
        $room101 = Room::where('room_number', '101')->firstOrFail();
        $room102 = Room::where('room_number', '102')->firstOrFail();

        $bookingA = $this->confirmedBooking('2026-12-10', '2026-12-12', ['room_ids' => [$room101->id]]);

        $other = User::factory()->create();
        $this->bookings->createBooking($this->bookingData('2026-12-20', '2026-12-22', ['room_ids' => [$room101->id]]), $other->id);

        // Bila memaksa memilih kamar 101 yang sudah dipakai orang lain di tanggal baru → ditolak.
        try {
            $this->bookings->processReschedule($bookingA, '2026-12-20', '2026-12-22', $this->user->id, $room101->id);
            $this->fail('Seharusnya menolak kamar 101 yang sudah dipesan pada tanggal baru.');
        } catch (RoomUnavailableException) {
            // diharapkan
        }

        // Bila tidak memaksa kamar lama, otomatis dialihkan ke unit bebas (102) agar tidak bentrok.
        $updated = $this->bookings->processReschedule($bookingA->refresh(), '2026-12-20', '2026-12-22', $this->user->id);
        $this->assertSame($room102->id, $updated->details->firstOrFail()->room_id);
    }

    public function test_reschedule_biaya_bertambah_menghitung_sisa_tagihan_berdasarkan_dana_terbayar(): void
    {
        // Kasus 1: Lunas 1 malam (330rb) lalu reschedule ke 2 malam (660rb) -> sisa tagihan 330rb (bukan 0!).
        $fullBooking = $this->confirmedBooking('2026-12-10', '2026-12-11');
        $fullBooking->payments()->create([
            'payment_type' => \App\Models\Payment::TYPE_GATEWAY,
            'payment_method' => \App\Models\Payment::METHOD_VA,
            'amount' => 330000,
            'status' => \App\Models\Payment::STATUS_SUCCESS,
        ]);

        $updatedFull = $this->bookings->processReschedule($fullBooking, '2026-12-14', '2026-12-16', $this->user->id);
        $this->assertSame(660000.0, (float) $updatedFull->total_amount);
        $this->assertSame(330000.0, (float) $updatedFull->remaining_amount);
        $this->assertSame(Booking::PAYMENT_DP_PAID, $updatedFull->payment_status);

        // Kasus 2: DP 50% (165rb dari 330rb) lalu reschedule ke 2 malam (660rb) -> sisa tagihan 495rb (660rb - 165rb).
        $dpBooking = $this->createBooking('2026-12-10', '2026-12-11', ['payment_scheme' => Booking::SCHEME_DP]);
        $dpBooking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_DP_PAID, 'expires_at' => null]);
        $dpBooking->payments()->create([
            'payment_type' => \App\Models\Payment::TYPE_GATEWAY,
            'payment_method' => \App\Models\Payment::METHOD_VA,
            'amount' => 165000,
            'status' => \App\Models\Payment::STATUS_SUCCESS,
        ]);

        $updatedDp = $this->bookings->processReschedule($dpBooking, '2026-12-17', '2026-12-19', $this->user->id);
        $this->assertSame(770000.0, (float) $updatedDp->total_amount); // Kamis + Jumat weekend
        $this->assertSame(605000.0, (float) $updatedDp->remaining_amount); // 770rb - 165rb
    }

    public function test_tamu_bisa_ajukan_pengembalian_dana_kelebihan_reschedule_dan_diproses_staf(): void
    {
        // Lunas 2 malam (660rb) lalu reschedule ke 1 malam (330rb) -> kelebihan 330rb.
        $booking = $this->confirmedBooking('2026-12-10', '2026-12-12');
        $booking->payments()->create([
            'payment_type' => \App\Models\Payment::TYPE_GATEWAY,
            'payment_method' => \App\Models\Payment::METHOD_VA,
            'amount' => 660000,
            'status' => \App\Models\Payment::STATUS_SUCCESS,
        ]);

        $this->bookings->processReschedule($booking, '2026-12-14', '2026-12-15', $this->user->id);

        $this->actingAs($this->user)
            ->post(route('my.bookings.refund', $booking->booking_code), [
                'refund_bank' => 'BCA',
                'refund_account_number' => '1234567890',
                'refund_account_name' => 'Tamu Test',
            ])
            ->assertRedirect(route('my.bookings.show', $booking->booking_code))
            ->assertSessionHas('success');

        $cancellation = Cancellation::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(Cancellation::TYPE_RESCHEDULE_OVERPAYMENT, $cancellation->request_type);
        $this->assertSame(330000.0, (float) $cancellation->refund_amount);
        $this->assertSame('pending', $cancellation->refund_status);

        $receptionist = User::factory()->create(['role' => User::ROLE_RECEPTIONIST]);
        $this->actingAs($receptionist)
            ->post(route('staff.cancellations.refund', $cancellation), [
                'refund_reference' => 'TRF-001',
            ])
            ->assertRedirect();

        $this->assertSame('done', $cancellation->refresh()->refund_status);
        $this->assertSame('TRF-001', $cancellation->refund_reference);

        // Setelah refund selisih selesai, halaman detail tidak lagi menampilkan tagihan kelebihan bayar yg belum diproses.
        $this->actingAs($this->user)
            ->get(route('my.bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('Pengembalian Dana Selesai')
            ->assertDontSee('Kelebihan bayar:');
    }

    public function test_pembatalan_mengosongkan_sisa_tagihan_dan_tamu_bisa_ajukan_refund_setelah_batal(): void
    {
        $receptionist = User::factory()->create(['role' => User::ROLE_RECEPTIONIST]);

        $dpBooking = $this->createBooking('2026-12-10', '2026-12-12', ['payment_scheme' => Booking::SCHEME_DP]);
        $dpBooking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_DP_PAID, 'expires_at' => null]);
        $dpBooking->payments()->create([
            'payment_type' => \App\Models\Payment::TYPE_GATEWAY,
            'payment_method' => \App\Models\Payment::METHOD_VA,
            'amount' => 330000,
            'status' => \App\Models\Payment::STATUS_SUCCESS,
        ]);

        // Ajukan pembatalan lalu setujui resepsionis (tanpa mengisi rekening di awal).
        $this->bookings->requestCancellation($dpBooking, 'Ada keperluan mendadak', $this->user->id);
        $this->bookings->approveCancellation($dpBooking->refresh(), $receptionist->id, 'Disetujui');

        $dpBooking->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $dpBooking->status);
        $this->assertSame(0.0, (float) $dpBooking->remaining_amount);

        // Di halaman detail, tombol Ajukan Pengembalian Dana tampil walau pembatalan sudah selesai.
        $this->actingAs($this->user)
            ->get(route('my.bookings.show', $dpBooking->booking_code))
            ->assertOk()
            ->assertSee('Ajukan Pengembalian Dana')
            ->assertSee('Tagihan Aktif');

        // Tamu mengirim rekening pengembalian dana setelah pembatalan.
        $this->actingAs($this->user)
            ->post(route('my.bookings.refund', $dpBooking->booking_code), [
                'refund_bank' => 'Mandiri',
                'refund_account_number' => '9988776655',
                'refund_account_name' => 'Tamu Uji Refund',
            ])
            ->assertRedirect(route('my.bookings.show', $dpBooking->booking_code));

        $cancellation = Cancellation::where('booking_id', $dpBooking->id)->firstOrFail();
        $this->assertSame('pending', $cancellation->refund_status);
        $this->assertSame(330000.0, (float) $cancellation->refund_amount);

        // Staf menyelesaikan refund -> status pembayaran booking menjadi refunded.
        $this->actingAs($receptionist)
            ->post(route('staff.cancellations.refund', $cancellation), [
                'refund_reference' => 'TRF-CANCEL-01',
            ])
            ->assertRedirect();

        $this->assertSame(Booking::PAYMENT_REFUNDED, $dpBooking->refresh()->payment_status);
        $this->assertSame('done', $cancellation->refresh()->refund_status);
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
