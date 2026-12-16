<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Route dasbor tamu #18–#28 + BookingPolicy (docs/TUGAS.md Fase 4).
 * Test tidak mengikuti redirect ke view karena file Blade milik branch frontend;
 * verifikasi view dilakukan sebagai smoke test saat merge ke staging.
 */
class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private RoomType $roomType;

    private BookingService $bookings;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 10:00:00');

        $this->bookings = app(BookingService::class);

        $this->owner = User::factory()->create([
            'name' => 'Pemilik', 'email' => 'owner@test.id', 'phone' => '081200000001',
            'password' => 'rahasia123', 'role' => User::ROLE_GUEST,
        ]);
        $this->other = User::factory()->create([
            'name' => 'Orang Lain', 'email' => 'other@test.id', 'phone' => '081200000002',
            'role' => User::ROLE_GUEST,
        ]);

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '101', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_checkout_ditolak_saat_kuota_kamar_habis(): void
    {
        // Satu-satunya unit sudah dipakai booking aktif pada tanggal yang sama.
        $this->bookingFor($this->owner, Booking::STATUS_CONFIRMED);

        $this->actingAs($this->owner)
            ->get(route('booking.checkout', [
                'room_type_id' => $this->roomType->id,
                'check_in_date' => '2026-12-10',
                'check_out_date' => '2026-12-12',
                'rooms' => 1,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_checkout_menampilkan_pratinjau_harga_dari_server(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('booking.checkout', [
                'room_type_id' => $this->roomType->id,
                'check_in_date' => '2026-12-10',
                'check_out_date' => '2026-12-12',
                'rooms' => 1,
            ]));

        $response->assertOk()
            ->assertSee('Ringkasan Biaya')
            ->assertSee('sum-total', false)
            // Pratinjau memakai endpoint server, bukan hitungan klien.
            ->assertSee('price-quote', false);

        // Regresi: script di luar @section ter-echo sebelum <!DOCTYPE sehingga
        // elemen belum ada dan pratinjau harga tidak pernah terpasang.
        $html = $response->getContent();
        $this->assertGreaterThan(
            stripos($html, '<!DOCTYPE'),
            strpos($html, 'quoteUrl'),
            'Script pratinjau harga harus berada di dalam layout (setelah DOM).'
        );
    }

    public function test_tamu_lain_tidak_bisa_membuka_booking(): void
    {
        $booking = $this->bookingFor($this->owner);

        $this->actingAs($this->other)
            ->get(route('my.bookings.show', $booking->booking_code))
            ->assertForbidden();
    }

    public function test_tamu_lain_tidak_bisa_reschedule_atau_membatalkan(): void
    {
        $booking = $this->bookingFor($this->owner, Booking::STATUS_CONFIRMED);

        $this->actingAs($this->other)
            ->post(route('my.bookings.reschedule.store', $booking->booking_code), [
                'new_check_in_date' => '2026-12-20',
                'new_check_out_date' => '2026-12-21',
            ])
            ->assertForbidden();

        $this->actingAs($this->other)
            ->post(route('my.bookings.cancel', $booking->booking_code), ['reason' => 'Coba-coba'])
            ->assertForbidden();
    }

    public function test_pemilik_bisa_unduh_invoice_pdf_tanpa_voucher(): void
    {
        $booking = $this->bookingFor($this->owner, Booking::STATUS_CONFIRMED);

        $invoice = $this->actingAs($this->owner)
            ->get(route('my.bookings.invoice', $booking->booking_code));

        $invoice->assertOk();
        $invoice->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $invoice->getContent());

        // Pastikan tombol Unduh E-Voucher sudah dihilangkan dari detail reservasi.
        $this->actingAs($this->owner)
            ->get(route('my.bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('Unduh Invoice')
            ->assertDontSee('Unduh E-Voucher');
    }

    public function test_unduhan_ditolak_sebelum_booking_terkonfirmasi(): void
    {
        $booking = $this->bookingFor($this->owner); // pending_payment

        $this->actingAs($this->owner)
            ->get(route('my.bookings.invoice', $booking->booking_code))
            ->assertRedirect(route('my.bookings.show', $booking->booking_code))
            ->assertSessionHas('error');
    }

    public function test_ulasan_hanya_bisa_setelah_check_out(): void
    {
        $booking = $this->bookingFor($this->owner, Booking::STATUS_CHECKED_OUT);

        $this->actingAs($this->owner)
            ->post(route('my.bookings.review', $booking->booking_code), [
                'rating' => 5,
                'comment' => 'Kamar bersih dan staf ramah.',
            ])
            ->assertRedirect(route('my.bookings.show', $booking->booking_code));

        $review = Review::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertSame($this->owner->id, $review->user_id);
        $this->assertTrue($review->is_published);
    }

    public function test_ulasan_sebelum_check_out_ditolak(): void
    {
        $booking = $this->bookingFor($this->owner, Booking::STATUS_CONFIRMED);

        $this->actingAs($this->owner)
            ->from(route('my.bookings.show', $booking->booking_code))
            ->post(route('my.bookings.review', $booking->booking_code), ['rating' => 4])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('reviews', ['booking_id' => $booking->id]);
    }

    public function test_ulasan_ganda_ditolak(): void
    {
        $booking = $this->bookingFor($this->owner, Booking::STATUS_CHECKED_OUT);

        Review::create([
            'booking_id' => $booking->id,
            'user_id' => $this->owner->id,
            'rating' => 4,
            'is_published' => true,
        ]);

        $this->actingAs($this->owner)
            ->from(route('my.bookings.show', $booking->booking_code))
            ->post(route('my.bookings.review', $booking->booking_code), ['rating' => 1])
            ->assertSessionHas('error');

        $this->assertSame(1, Review::where('booking_id', $booking->id)->count());
    }

    public function test_reschedule_dan_pembatalan_lewat_controller(): void
    {
        $booking = $this->bookingFor($this->owner, Booking::STATUS_CONFIRMED);

        $this->actingAs($this->owner)
            ->post(route('my.bookings.reschedule.store', $booking->booking_code), [
                'new_check_in_date' => '2026-12-20',
                'new_check_out_date' => '2026-12-21',
            ])
            ->assertRedirect(route('my.bookings.show', $booking->booking_code))
            ->assertSessionHas('success');

        $other = $this->bookingFor($this->owner, Booking::STATUS_CONFIRMED, '2026-12-22', '2026-12-23');

        $this->actingAs($this->owner)
            ->post(route('my.bookings.cancel', $other->booking_code), ['reason' => 'Batal'])
            ->assertRedirect(route('my.bookings.show', $other->booking_code))
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_CANCELLATION_REQUESTED, $other->refresh()->status);

        $receptionist = User::factory()->create(['role' => User::ROLE_RECEPTIONIST]);
        $this->actingAs($receptionist)
            ->post(route('staff.cancellations.approve', $other->booking_code), ['staff_note' => 'OK'])
            ->assertRedirect();

        $this->assertSame(Booking::STATUS_CANCELLED, $other->refresh()->status);
    }

    public function test_profil_bisa_diperbarui(): void
    {
        $this->actingAs($this->owner)
            ->put(route('my.profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'baru@test.id',
                'phone' => '081299999999',
            ])
            ->assertRedirect();

        $user = $this->owner->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@test.id', $user->email);
        $this->assertSame('081299999999', $user->phone);
    }

    public function test_email_profil_bentrok_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->from(route('my.profile.edit'))
            ->put(route('my.profile.update'), [
                'name' => 'Pemilik',
                'email' => $this->other->email,
                'phone' => '0812',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_password_lama_salah_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->from(route('my.profile.edit'))
            ->put(route('my.profile.password'), [
                'current_password' => 'salah',
                'password' => 'passwordBaru1',
                'password_confirmation' => 'passwordBaru1',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('rahasia123', $this->owner->refresh()->password));
    }

    public function test_password_berhasil_diubah(): void
    {
        $this->actingAs($this->owner)
            ->put(route('my.profile.password'), [
                'current_password' => 'rahasia123',
                'password' => 'passwordBaru1',
                'password_confirmation' => 'passwordBaru1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('passwordBaru1', $this->owner->refresh()->password));
    }

    private function bookingFor(
        User $user,
        string $status = Booking::STATUS_PENDING_PAYMENT,
        string $in = '2026-12-10',
        string $out = '2026-12-12'
    ): Booking {
        $booking = $this->bookings->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $in,
            'check_out_date' => $out,
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => $user->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
            'addons' => [],
        ], $user->id);

        if ($status !== Booking::STATUS_PENDING_PAYMENT) {
            $booking->update([
                'status' => $status,
                'payment_status' => Booking::PAYMENT_PAID,
                'expires_at' => null,
            ]);
        }

        return $booking->refresh();
    }
}
