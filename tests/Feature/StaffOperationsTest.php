<?php

namespace Tests\Feature;

use App\Exceptions\RoomUnavailableException;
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

    public function test_walk_in_tanggal_setelah_hari_ini_ditolak(): void
    {
        $this->actingAs($this->receptionist)
            ->from(route('staff.walk-in.create'))
            ->post(route('staff.walk-in.store'), [
                'room_type_id' => $this->roomType->id,
                'room_id' => $this->room101->id,
                'customer_name' => 'Tamu Masa Depan',
                'customer_phone' => '081200000010',
                'check_in_date' => now()->addDays(2)->toDateString(),
                'check_out_date' => now()->addDays(4)->toDateString(),
                'adults' => 1,
                'children' => 0,
                'payment_scheme' => Booking::SCHEME_FULL,
                'payment_method' => Payment::METHOD_CASH,
            ])
            ->assertRedirect(route('staff.walk-in.create'))
            ->assertSessionHasErrors('check_in_date');

        $this->assertSame(Room::STATUS_AVAILABLE, $this->room101->fresh()->status);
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

    public function test_admin_dan_housekeeping_bisa_ubah_status_sedangkan_resepsionis_hanya_pantau(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), [
                'status' => Room::STATUS_MAINTENANCE,
                'notes' => 'AC rusak berat',
            ])
            ->assertOk();

        // Resepsionis melihat tampilan papan kamar yang sama (dengan catatan kerusakan aktif), tanpa tombol ubah status.
        $this->actingAs($this->receptionist)
            ->get(route('staff.housekeeping.index'))
            ->assertOk()
            ->assertSee('Mode Pantau (Resepsionis)')
            ->assertSee('AC rusak berat')
            ->assertDontSee('data-room-status', false);

        $this->actingAs($this->receptionist)
            ->patchJson(route('staff.housekeeping.status', $this->room101), [
                'status' => Room::STATUS_AVAILABLE,
            ])
            ->assertForbidden();

        // Admin memiliki akses mengubah status kamar di Papan Status Kamar.
        $this->actingAs($admin)
            ->get(route('staff.housekeeping.index'))
            ->assertOk()
            ->assertSee('data-room-status', false);

        $this->actingAs($admin)
            ->patchJson(route('staff.housekeeping.status', $this->room101), [
                'status' => Room::STATUS_AVAILABLE,
                'notes' => 'Selesai diperbaiki admin',
            ])
            ->assertOk();

        // Setelah kembali siap disewakan, catatan pada kartu kamar otomatis dibersihkan.
        $this->assertNull($this->room101->refresh()->notes);

        $this->actingAs($this->receptionist)
            ->get(route('staff.housekeeping.index'))
            ->assertOk()
            ->assertDontSee('AC rusak berat')
            ->assertDontSee('Selesai diperbaiki admin');
    }

    public function test_dashboard_dan_laporan_admin_menampilkan_metrik_bisnis_hotel(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kas Bersih Hari Ini')
            ->assertSee('Kamar Terisi Hari Ini')
            ->assertSee('Tipe Kamar Terlaris (Bulan Ini)')
            ->assertSee('Perlu Tindakan');

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Nota Keuangan Periode')
            ->assertSee('Keuntungan Bersih')
            ->assertSee('Pengembalian Dana Selesai')
            ->assertSee('Tipe Kamar Terlaris')
            ->assertSee('Kanal Pemesanan');
    }

    public function test_dashboard_kas_bersih_otomatis_berkurang_saat_refund_selesai(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $booking = $this->confirmedBooking();
        $booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => 300000,
            'status' => Payment::STATUS_SUCCESS,
            'verified_at' => now(),
        ]);

        $cancellation = \App\Models\Cancellation::create([
            'booking_id' => $booking->id,
            'request_type' => \App\Models\Cancellation::TYPE_CANCELLATION,
            'previous_status' => Booking::STATUS_CONFIRMED,
            'status' => \App\Models\Cancellation::STATUS_APPROVED,
            'reason' => 'Batal',
            'refund_eligible' => true,
            'refund_amount' => 100000,
            'refund_status' => 'pending',
        ]);
        $booking->update(['status' => Booking::STATUS_CANCELLED, 'remaining_amount' => 0]);

        $this->bookings->completeRefund($cancellation, $admin->id, 'TRF-NET-1');

        // 300.000 masuk - 100.000 refund = Rp 200.000 kas bersih hari ini.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rp 200.000')
            ->assertSee('Refund Rp 100.000');
    }

    public function test_front_desk_pisahkan_checkin_hari_ini_dan_semua_reservasi(): void
    {
        $todayBooking = $this->confirmedBooking([
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'customer_name' => 'Tamu Hari Ini',
        ]);

        $futureBooking = $this->confirmedBooking([
            'check_in_date' => now()->addDays(4)->toDateString(),
            'check_out_date' => now()->addDays(5)->toDateString(),
            'customer_name' => 'Tamu Minggu Depan',
        ]);

        $this->actingAs($this->receptionist)
            ->get(route('staff.front-desk.index', ['tab' => 'checkin']))
            ->assertOk()
            ->assertSee($todayBooking->booking_code)
            ->assertDontSee($futureBooking->booking_code);

        $this->actingAs($this->receptionist)
            ->get(route('staff.front-desk.index', ['tab' => 'reservations']))
            ->assertOk()
            ->assertSee($todayBooking->booking_code)
            ->assertSee($futureBooking->booking_code)
            ->assertSee('Belum Harinya');
    }

    public function test_checkin_dapat_mencatat_pelunasan_sisa_tagihan_dp(): void
    {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'rooms' => 1,
            'customer_name' => 'Tamu DP',
            'customer_email' => 'dp@uji.test',
            'customer_phone' => '081200000009',
            'payment_scheme' => Booking::SCHEME_DP,
        ]);
        $booking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_DP_PAID]);

        $this->assertGreaterThan(0, (float) $booking->remaining_amount);

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-in', $booking->booking_code), [
                'room_id' => $this->room101->id,
                'settle_remaining' => '1',
                'payment_method' => Payment::METHOD_CASH,
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CHECKED_IN, $booking->status);
        $this->assertSame(Booking::PAYMENT_PAID, $booking->payment_status);
        $this->assertSame(0.0, (float) $booking->remaining_amount);
    }

    public function test_walk_in_menolak_kamar_yang_bentrok_dengan_booking_mendatang(): void
    {
        Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '102', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);

        // Kamar 101 sudah dipesan online untuk lusa (2 hari ke depan) hingga +3 hari.
        $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'rooms' => 1,
            'room_ids' => [$this->room101->id],
            'customer_name' => 'Tamu Online',
            'customer_email' => 'online@uji.test',
            'customer_phone' => '081200000010',
            'payment_scheme' => Booking::SCHEME_FULL,
        ])->update(['status' => Booking::STATUS_CONFIRMED]);

        // Walk-in hari ini hingga +3 hari pada kamar 101 harus ditolak walau kuota kategori masih tersisa (kamar 102 bebas).
        $this->expectException(RoomUnavailableException::class);

        $this->actingAs($this->receptionist);
        $this->bookings->createWalkInBooking([
            'room_type_id' => $this->roomType->id,
            'room_id' => $this->room101->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'adults' => 1,
            'customer_name' => 'Tamu Walkin',
            'customer_email' => 'walkin@uji.test',
            'customer_phone' => '081200000011',
            'payment_scheme' => Booking::SCHEME_FULL,
            'payment_method' => Payment::METHOD_CASH,
        ]);
    }

    public function test_checkin_multi_kamar_menandai_seluruh_kamar_terpakai(): void
    {
        $room102 = Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '102', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);

        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'rooms' => 2,
            'room_ids' => [$this->room101->id, $room102->id],
            'customer_name' => 'Tamu Rombongan',
            'customer_email' => 'group@uji.test',
            'customer_phone' => '081200000012',
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);
        $booking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_PAID]);

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-in', $booking->booking_code), [
                'room_id' => $this->room101->id,
            ])
            ->assertRedirect();

        $this->assertSame(Room::STATUS_OCCUPIED, $this->room101->fresh()->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $room102->fresh()->status);
    }

    public function test_detail_transaksi_menampilkan_rincian_pesanan(): void
    {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(4)->toDateString(),
            'rooms' => 1,
            'room_ids' => [$this->room101->id],
            'adults' => 2,
            'customer_name' => 'Tamu Detail Transaksi',
            'customer_email' => 'detail@uji.test',
            'customer_phone' => '081200000099',
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_CASH,
            'amount' => $booking->total_amount,
            'status' => Payment::STATUS_SUCCESS,
            'verified_by' => $this->receptionist->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($this->receptionist)
            ->get(route('staff.payments.index'))
            ->assertOk()
            ->assertSee('Detail Pesanan')
            ->assertSee($this->roomType->name)
            ->assertSee('Kamar 101')
            ->assertSee('Total Tagihan Booking');
    }

    public function test_checkin_dan_checkout_mencatat_jam_aktual_dan_denda_late_checkout(): void
    {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'rooms' => 1,
            'room_ids' => [$this->room101->id],
            'customer_name' => 'Tamu Late Checkout',
            'customer_email' => 'late@uji.test',
            'customer_phone' => '081200000088',
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);
        $booking->update([
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'remaining_amount' => 0,
        ]);

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-in', $booking->booking_code), [
                'room_id' => $this->room101->id,
                'check_in_time' => '13:15',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('booking_status_logs', [
            'booking_id' => $booking->id,
            'new_status' => Booking::STATUS_CHECKED_IN,
            'notes' => 'Check-in pukul 13:15 WIB ke kamar 101',
        ]);

        $originalTotal = (float) $booking->fresh()->total_amount;

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-out', $booking->booking_code), [
                'check_out_time' => '14:30',
                'payment_method' => Payment::METHOD_CASH,
                'extra_charges' => [
                    ['description' => 'Denda Late Check-out (3 jam)', 'amount' => 150000],
                ],
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CHECKED_OUT, $booking->status);
        $this->assertEquals($originalTotal + 150000, (float) $booking->total_amount);
        $this->assertDatabaseHas('extra_charges', [
            'booking_id' => $booking->id,
            'description' => 'Denda Late Check-out (3 jam)',
            'amount' => 150000,
        ]);
        $this->assertDatabaseHas('booking_status_logs', [
            'booking_id' => $booking->id,
            'new_status' => Booking::STATUS_CHECKED_OUT,
            'notes' => 'Check-out pukul 14:30 WIB dengan biaya tambahan.',
        ]);
    }

    public function test_resepsionis_dapat_menandai_no_show_untuk_jadwal_check_in_terlewat(): void
    {
        $missed = Booking::create([
            'booking_code' => 'BK-NOSHOW-001',
            'customer_name' => 'Tamu Tidak Hadir',
            'customer_email' => 'noshow@uji.test',
            'customer_phone' => '081200000077',
            'check_in_date' => now()->subDay()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'total_nights' => 2,
            'adults' => 2,
            'children' => 0,
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_DP_PAID,
            'payment_scheme' => Booking::SCHEME_DP,
            'subtotal' => 600000,
            'addon_total' => 0,
            'discount_amount' => 0,
            'tax_amount' => 60000,
            'total_amount' => 660000,
            'dp_amount' => 330000,
            'remaining_amount' => 330000,
        ]);

        $missed->details()->create([
            'room_type_id' => $this->roomType->id,
            'quantity' => 1,
            'room_id' => $this->room101->id,
            'price_per_night' => [['date' => now()->subDay()->toDateString(), 'type' => 'weekday', 'price' => 300000]],
        ]);

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.no-show', $missed->booking_code))
            ->assertRedirect()
            ->assertSessionHas('success');

        $missed->refresh();
        $this->assertSame(Booking::STATUS_NO_SHOW, $missed->status);
        $this->assertEquals(0, (float) $missed->remaining_amount);
        $this->assertSame(Booking::PAYMENT_DP_PAID, $missed->payment_status);
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room101->fresh()->status);
    }

    public function test_transaksi_menampilkan_badge_dibatalkan_dan_refund_saat_pesanan_dibatalkan(): void
    {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(12)->toDateString(),
            'rooms' => 1,
            'room_ids' => [$this->room101->id],
            'customer_name' => 'Tamu Batal Refund',
            'customer_email' => 'batalrefund@uji.test',
            'customer_phone' => '081200000066',
            'payment_scheme' => Booking::SCHEME_FULL,
        ]);

        $booking->update([
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'remaining_amount' => 0,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_TRANSFER,
            'amount' => $booking->total_amount,
            'status' => Payment::STATUS_SUCCESS,
            'verified_by' => $this->receptionist->id,
            'verified_at' => now(),
        ]);

        $this->bookings->requestCancellation($booking, 'Batal perjalanan', $this->receptionist->id, [
            'refund_bank' => 'BCA',
            'refund_account_number' => '1234567890',
            'refund_account_name' => 'Tamu Batal Refund',
        ]);

        $this->bookings->approveCancellation($booking->fresh(), $this->receptionist->id, 'Disetujui', true, 'REF-BCA-001');

        $this->actingAs($this->receptionist)
            ->get(route('staff.payments.index'))
            ->assertOk()
            ->assertSee('Berhasil')
            ->assertSee('Dibatalkan')
            ->assertSee('Dana Dikembalikan')
            ->assertSee('Keterangan Pembatalan')
            ->assertSee('REF-BCA-001');
    }
}
