<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test halaman publik hasil integrasi Fase 2.
 * Memastikan view beranda, katalog, dan detail bisa dirender tanpa error
 * (view memakai variabel dari controller, bukan data hardcode).
 */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_tampil_dengan_state_kosong(): void
    {
        // Seeder tidak dijalankan; view harus tetap aman saat data kosong.
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada kamar unggulan')
            ->assertSee('Belum ada ulasan');
    }

    public function test_katalog_dan_detail_kamar_tampil(): void
    {
        $roomType = $this->roomType();
        Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'floor' => 1,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $this->get('/rooms')
            ->assertOk()
            ->assertSee($roomType->name)
            ->assertSee('Mulai dari');

        // Dengan tanggal: tampilkan rincian tarif per malam dan sisa kuota.
        // Pakai akhir pekan berikutnya agar label "Weekend" selalu teruji.
        $saturday = now()->startOfDay()->next('Saturday');
        $checkIn = $saturday->toDateString();
        $checkOut = $saturday->copy()->addDays(2)->toDateString();

        $this->get('/rooms?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee('Rincian tarif per malam')
            ->assertSee('Sisa 1 kamar')
            // Nomor & lantai unit fisik ikut tampil agar selaras tape chart.
            ->assertSee('Lantai 1')
            ->assertSee('101');

        $this->get('/rooms/'.$roomType->slug.'?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee($roomType->name)
            ->assertSee('Weekend');
    }

    public function test_tipe_kamar_penuh_tidak_bisa_dipesan(): void
    {
        $roomType = $this->roomType();
        $room = Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '201',
            'floor' => 2,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $checkIn = now()->addDays(5)->toDateString();
        $checkOut = now()->addDays(7)->toDateString();

        $booking = Booking::create([
            'booking_code' => 'BK-PENUH-'.uniqid(),
            'customer_name' => 'Tamu Penuh', 'customer_email' => 'penuh@uji.test',
            'customer_phone' => '081200000000',
            'check_in_date' => $checkIn, 'check_out_date' => $checkOut,
            'total_nights' => 2, 'adults' => 2, 'children' => 0,
            'status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_PAID,
            'payment_scheme' => Booking::SCHEME_FULL,
            'subtotal' => 600000, 'total_amount' => 600000,
        ]);

        BookingDetail::create([
            'booking_id' => $booking->id,
            'room_type_id' => $roomType->id,
            'quantity' => 1,
            'room_id' => $room->id,
            'price_per_night' => [['date' => $checkIn, 'type' => 'weekday', 'price' => 300000]],
        ]);

        // Katalog menyembunyikan tipe kamar yang kuotanya habis.
        $this->get('/rooms?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee('Kamar tidak tersedia untuk tanggal ini');

        // Halaman detail tetap bisa dibuka, tetapi tombol pesan dinonaktifkan.
        $this->get('/rooms/'.$roomType->slug.'?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee('Kamar untuk tanggal ini sudah habis');
    }

    private function roomType(): RoomType
    {
        return RoomType::create([
            'name' => 'Deluxe Test',
            'slug' => 'deluxe-test',
            'base_price' => 300000,
            'weekend_price' => 400000,
            'capacity' => 2,
            'size' => 24,
            'bed_type' => 'Queen',
            'is_active' => true,
        ]);
    }
}
