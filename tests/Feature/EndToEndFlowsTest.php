<?php

namespace Tests\Feature;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengujian alur utama menyeluruh untuk seluruh role:
 * Guest/User, Receptionist, Housekeeping, dan Admin.
 */
class EndToEndFlowsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $receptionist;
    private User $housekeeping;
    private User $guest;
    private RoomType $roomType;
    private Room $room101;
    private Room $room102;
    private Addon $addon;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-15 10:00:00');

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->receptionist = User::factory()->create(['role' => User::ROLE_RECEPTIONIST]);
        $this->housekeeping = User::factory()->create(['role' => User::ROLE_HOUSEKEEPING]);
        $this->guest = User::factory()->create([
            'role' => User::ROLE_GUEST,
            'phone' => '081234567890',
        ]);

        $this->roomType = RoomType::create([
            'name' => 'Deluxe Room',
            'slug' => 'deluxe-room',
            'description' => 'Kamar nyaman.',
            'base_price' => 350000,
            'weekend_price' => 450000,
            'capacity' => 2,
            'size' => 28,
            'bed_type' => 'Queen',
            'is_active' => true,
        ]);

        $this->room101 = Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '101',
            'floor' => 1,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $this->room102 = Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '102',
            'floor' => 1,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $this->addon = Addon::create([
            'name' => 'Sarapan',
            'price' => 50000,
            'unit_type' => Addon::UNIT_PER_PERSON,
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_semua_role_staf_dapat_dimuat_tanpa_error(): void
    {
        $booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDay()->toDateString(),
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => $this->guest->name,
            'customer_email' => $this->guest->email,
            'customer_phone' => $this->guest->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
        ], $this->guest->id);

        $booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_QRIS,
            'amount' => $booking->total_amount,
            'status' => Payment::STATUS_SUCCESS,
            'transaction_id' => 'trx-dash-1',
        ]);

        foreach ([$this->admin, $this->receptionist, $this->housekeeping] as $staff) {
            $this->actingAs($staff)
                ->get(route('admin.dashboard'))
                ->assertOk();
        }
    }

    public function test_alur_lengkap_user_dari_katalog_booking_bayar_checkin_checkout_dan_ulasan(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        Http::fake([
            '*/snap/v1/transactions' => Http::response([
                'token' => 'snap-tok-1',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-tok-1',
            ], 201),
        ]);

        // 1. Tamu mencari kamar & melihat detail.
        $this->get(route('rooms.index', [
            'check_in_date' => '2026-12-15',
            'check_out_date' => '2026-12-16',
            'rooms' => 1,
            'adults' => 2,
        ]))->assertOk()->assertSee('Deluxe Room');

        $this->get(route('rooms.show', [
            'roomType' => $this->roomType->slug,
            'check_in_date' => '2026-12-15',
            'check_out_date' => '2026-12-16',
            'rooms' => 1,
        ]))->assertOk()->assertSee('Pesan Sekarang');

        // 2. Checkout & buat booking (DP 50%).
        $this->actingAs($this->guest)
            ->get(route('booking.checkout', [
                'room_type_id' => $this->roomType->id,
                'check_in_date' => '2026-12-15',
                'check_out_date' => '2026-12-16',
                'rooms' => 1,
                'adults' => 2,
            ]))
            ->assertOk();

        $storeResp = $this->actingAs($this->guest)->post(route('booking.store'), [
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-15',
            'check_out_date' => '2026-12-16',
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => $this->guest->name,
            'customer_email' => $this->guest->email,
            'customer_phone' => $this->guest->phone,
            'addons' => [$this->addon->id => 1],
            'payment_scheme' => Booking::SCHEME_DP,
        ]);

        $booking = Booking::where('user_id', $this->guest->id)->latest('id')->firstOrFail();
        $storeResp->assertRedirect(route('payment.show', $booking->booking_code));

        // 3. Halaman pembayaran menghasilkan transaksi gateway dan mempertahankan link saat refresh.
        $this->actingAs($this->guest)
            ->get(route('payment.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('snap-tok-1');

        $this->actingAs($this->guest)
            ->get(route('payment.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('snap-tok-1');

        // 4. Midtrans mengirim webhook pending lalu settlement.
        $due = number_format((float) $booking->dp_amount, 2, '.', '');
        $sig = hash('sha512', $booking->booking_code.'200'.$due.'test-key');

        $this->postJson('/api/payments/webhook', [
            'order_id' => $booking->booking_code,
            'status_code' => '200',
            'gross_amount' => $due,
            'transaction_id' => 'trx-e2e-1',
            'transaction_status' => 'pending',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $this->postJson('/api/payments/webhook', [
            'order_id' => $booking->booking_code,
            'status_code' => '200',
            'gross_amount' => $due,
            'transaction_id' => 'trx-e2e-1',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->status);
        $this->assertSame(Booking::PAYMENT_DP_PAID, $booking->payment_status);

        // 5. Menu payment resepsionis menampilkan transaksi sebagai berhasil (bukan menunggu).
        $this->actingAs($this->receptionist)
            ->get(route('staff.payments.index', ['status' => Payment::STATUS_PENDING]))
            ->assertOk()
            ->assertDontSee($booking->booking_code);

        $this->actingAs($this->receptionist)
            ->get(route('staff.payments.index', ['status' => Payment::STATUS_SUCCESS]))
            ->assertOk()
            ->assertSee($booking->booking_code);

        // 6. Resepsionis check-in lalu check-out dengan biaya tambahan.
        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-in', $booking->booking_code), [
                'room_id' => $this->room101->id,
                'identity_type' => 'ktp',
                'identity_number' => '3171000000000123',
            ])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CHECKED_IN, $booking->refresh()->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room101->refresh()->status);

        // Tombol invoice tetap tersedia di detail tamu setelah check-in.
        $this->actingAs($this->guest)
            ->get(route('my.bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('Unduh Invoice');

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-out', $booking->booking_code), [
                'payment_method' => Payment::METHOD_CASH,
                'extra_charges' => [
                    ['description' => 'Minibar', 'amount' => 50000],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CHECKED_OUT, $booking->refresh()->status);
        $this->assertSame(Booking::PAYMENT_PAID, $booking->payment_status);
        $this->assertSame(Room::STATUS_DIRTY, $this->room101->refresh()->status);

        // Invoice PDF dapat diunduh setelah check-out.
        $this->actingAs($this->guest)
            ->get(route('my.bookings.invoice', $booking->booking_code))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 7. Tamu mengirim ulasan.
        $this->actingAs($this->guest)
            ->post(route('my.bookings.review', $booking->booking_code), [
                'rating' => 5,
                'comment' => 'Sangat memuaskan!',
            ])
            ->assertRedirect(route('my.bookings.show', $booking->booking_code));

        // 8. Housekeeping membersihkan kamar kembali sampai available.
        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), ['status' => Room::STATUS_CLEANING])
            ->assertOk();

        $this->actingAs($this->housekeeping)
            ->patchJson(route('staff.housekeeping.status', $this->room101), ['status' => Room::STATUS_AVAILABLE])
            ->assertOk();

        $this->assertSame(Room::STATUS_AVAILABLE, $this->room101->refresh()->status);
    }

    public function test_pembatalan_menutup_payment_pending_dan_halaman_payment_tidak_tampil_sukses(): void
    {
        $booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-20',
            'check_out_date' => '2026-12-21',
            'rooms' => 1,
            'adults' => 1,
            'children' => 0,
            'customer_name' => $this->guest->name,
            'customer_email' => $this->guest->email,
            'customer_phone' => $this->guest->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
        ], $this->guest->id);

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => $booking->total_amount,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($this->guest)
            ->post(route('my.bookings.cancel', $booking->booking_code), ['reason' => 'Batal berangkat'])
            ->assertRedirect(route('my.bookings.show', $booking->booking_code));

        $this->assertSame(Booking::STATUS_CANCELLATION_REQUESTED, $booking->refresh()->status);

        $this->actingAs($this->receptionist)
            ->post(route('staff.cancellations.approve', $booking->booking_code), ['staff_note' => 'Disetujui'])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->refresh()->status);
        $this->assertSame(Payment::STATUS_FAILED, $payment->refresh()->status);

        $this->actingAs($this->guest)
            ->get(route('payment.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('Pesanan ini telah dibatalkan.')
            ->assertDontSee('Pembayaran berhasil.');
    }

    public function test_sinkronisasi_payment_menu_resepsionis_dan_validasi_slug_admin(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => today()->toDateString(),
            'check_out_date' => today()->addDay()->toDateString(),
            'rooms' => 1,
            'adults' => 1,
            'children' => 0,
            'customer_name' => $this->guest->name,
            'customer_email' => $this->guest->email,
            'customer_phone' => $this->guest->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
        ], $this->guest->id);

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => $booking->total_amount,
            'status' => Payment::STATUS_PENDING,
            'snap_order_id' => $booking->booking_code,
        ]);

        Http::fake([
            '*/v2/'.$booking->booking_code.'/status' => Http::response([
                'order_id' => $booking->booking_code,
                'status_code' => '200',
                'gross_amount' => number_format((float) $booking->total_amount, 2, '.', ''),
                'transaction_status' => 'settlement',
                'transaction_id' => 'trx-sync-1',
                'payment_type' => 'bank_transfer',
            ], 200),
        ]);

        $this->actingAs($this->receptionist)
            ->post(route('staff.payments.sync', $payment))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->refresh()->status);

        // Walk-in pada sisa 1 kamar fisik berhasil (khusus check-in hari ini).
        $this->actingAs($this->receptionist)
            ->post(route('staff.walk-in.store'), [
                'room_type_id' => $this->roomType->id,
                'room_id' => $this->room102->id,
                'customer_name' => 'Walk In 1',
                'customer_phone' => '081299990001',
                'check_in_date' => today()->toDateString(),
                'check_out_date' => today()->addDay()->toDateString(),
                'adults' => 1,
                'payment_scheme' => Booking::SCHEME_FULL,
                'payment_method' => Payment::METHOD_CASH,
            ])
            ->assertRedirect(route('staff.front-desk.index'));

        // Slug otomatis dari nama yang duplikat mengembalikan error validasi (bukan 500).
        $this->actingAs($this->admin)
            ->post(route('admin.room-types.store'), [
                'name' => 'Deluxe Room',
                'slug' => '',
                'base_price' => 300000,
                'weekend_price' => 400000,
                'capacity' => 2,
                'size' => 24,
                'bed_type' => 'Queen',
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_addon_pembayaran_exclude_booking_reschedule_dan_konfirmasi_front_desk(): void
    {
        $booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-20',
            'check_out_date' => '2026-12-22',
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => $this->guest->name,
            'customer_email' => $this->guest->email,
            'customer_phone' => $this->guest->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
            'addons' => [$this->addon->id => 2],
        ], $this->guest->id);

        // Halaman pembayaran menampilkan rincian layanan tambahan (add-on).
        $this->actingAs($this->guest)
            ->get(route('payment.show', $booking->booking_code))
            ->assertOk()
            ->assertSee($this->addon->name)
            ->assertSee('Total add-on');

        // API availability dengan exclude_booking_id menghitung ulang kuota tanpa menahan booking milik tamu sendiri.
        $this->getJson('/api/availability?'.http_build_query([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-20',
            'check_out_date' => '2026-12-22',
            'exclude_booking_id' => $booking->id,
        ]))->assertOk()->assertJsonPath('available', 2);

        // Front desk menyertakan konfirmasi check-in & check-out.
        $booking->update([
            'status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'check_in_date' => today(),
            'check_out_date' => today()->addDays(2),
        ]);

        $this->actingAs($this->receptionist)
            ->get(route('staff.front-desk.index', ['date' => today()->toDateString(), 'tab' => 'checkin']))
            ->assertOk()
            ->assertSee('Konfirmasi Check-in');
    }

    public function test_pemilihan_nomor_kamar_pengajuan_pembatalan_resepsionis_dan_early_checkout(): void
    {
        $checkIn = today()->toDateString();
        $checkOut = today()->addDays(2)->toDateString();

        // 1. Tamu memilih nomor kamar spesifik (102) saat pesan / checkout.
        $this->actingAs($this->guest)
            ->post(route('booking.store'), [
                'room_type_id' => $this->roomType->id,
                'room_ids' => [$this->room102->id],
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'rooms' => 1,
                'adults' => 2,
                'children' => 0,
                'customer_name' => $this->guest->name,
                'customer_email' => $this->guest->email,
                'customer_phone' => $this->guest->phone,
                'payment_scheme' => Booking::SCHEME_FULL,
            ])
            ->assertRedirect();

        $booking = Booking::where('user_id', $this->guest->id)->latest('id')->firstOrFail();
        $this->assertSame($this->room102->id, (int) $booking->details()->firstOrFail()->room_id);

        // Kamar 102 tidak boleh bisa dipesan lagi oleh tamu lain pada tanggal beririsan.
        $otherGuest = User::factory()->create(['role' => User::ROLE_GUEST]);
        $this->actingAs($otherGuest)
            ->post(route('booking.store'), [
                'room_type_id' => $this->roomType->id,
                'room_ids' => [$this->room102->id],
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'rooms' => 1,
                'adults' => 1,
                'children' => 0,
                'customer_name' => $otherGuest->name,
                'customer_email' => $otherGuest->email,
                'customer_phone' => '081233344455',
                'payment_scheme' => Booking::SCHEME_FULL,
            ])
            ->assertSessionHas('error');

        // 2. Tamu mengajukan pembatalan -> menunggu konfirmasi resepsionis -> ditolak -> dipulihkan.
        $this->actingAs($this->guest)
            ->post(route('my.bookings.cancel', $booking->booking_code), ['reason' => 'Ingin ubah rencana'])
            ->assertRedirect(route('my.bookings.show', $booking->booking_code));

        $this->assertSame(Booking::STATUS_CANCELLATION_REQUESTED, $booking->refresh()->status);

        $this->actingAs($this->receptionist)
            ->get(route('staff.cancellations.index'))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('Ingin ubah rencana');

        $this->actingAs($this->receptionist)
            ->post(route('staff.cancellations.reject', $booking->booking_code), ['staff_note' => 'Jadwal masih bisa dipakai'])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->refresh()->status);

        // 3. Simulasi booking terkonfirmasi lalu check-in memakai kamar pilihan 102 + early check-out terlihat.
        $booking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_PAID, 'expires_at' => null]);

        $this->actingAs($this->receptionist)
            ->post(route('staff.front-desk.check-in', $booking->booking_code), [
                'room_id' => $this->room102->id,
                'identity_type' => 'ktp',
                'identity_number' => '317100112233',
            ])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CHECKED_IN, $booking->refresh()->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room102->refresh()->status);

        $this->actingAs($this->receptionist)
            ->get(route('staff.front-desk.index', ['tab' => 'checkout', 'date' => $checkIn]))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('Early');

        // 4. Uji pengajuan pembatalan disetujui resepsionis pada booking lain.
        $booking2 = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'room_ids' => [$this->room101->id],
            'check_in_date' => today()->addDays(5)->toDateString(),
            'check_out_date' => today()->addDays(7)->toDateString(),
            'rooms' => 1,
            'adults' => 1,
            'children' => 0,
            'customer_name' => $otherGuest->name,
            'customer_email' => $otherGuest->email,
            'customer_phone' => '081233344455',
            'payment_scheme' => Booking::SCHEME_FULL,
        ], $otherGuest->id);

        $this->actingAs($otherGuest)
            ->post(route('my.bookings.cancel', $booking2->booking_code), ['reason' => 'Batal berangkat']);

        $this->actingAs($this->receptionist)
            ->post(route('staff.cancellations.approve', $booking2->booking_code), ['staff_note' => 'Disetujui'])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking2->refresh()->status);
        $this->assertSame(1, app(\App\Services\AvailabilityService::class)->getAvailablePhysicalRooms(
            $this->roomType->id,
            today()->addDays(5)->toDateString(),
            today()->addDays(7)->toDateString()
        )->where('id', $this->room101->id)->count());
    }
}
