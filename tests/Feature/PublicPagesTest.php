<?php

namespace Tests\Feature;

use App\Models\Amenity;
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
            ->assertSee('Tersedia 1 / 1 kamar')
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

    public function test_beranda_menampilkan_brand_dan_galeri_the_manuk(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('The Manuk')
            ->assertSee('logo-the-manuk-biru.webp')
            ->assertSee('logo-the-manuk-putih.webp')
            ->assertSee('outdoor-09.webp')
            ->assertSee('indoor-02.webp');
    }

    public function test_filter_katalog_memakai_logika_and_kuota_kamar_dan_kapasitas(): void
    {
        $wifi = Amenity::create(['name' => 'Wi-Fi', 'icon' => 'fa-wifi']);
        $tub = Amenity::create(['name' => 'Bathtub', 'icon' => 'fa-bath']);

        $standard = RoomType::create([
            'name' => 'Kamar Standar Filter',
            'slug' => 'kamar-standar-filter',
            'base_price' => 300000,
            'weekend_price' => 350000,
            'capacity' => 2,
            'size' => 20,
            'bed_type' => 'Queen',
            'is_active' => true,
        ]);
        $standard->amenities()->attach([$wifi->id]);
        Room::create([
            'room_type_id' => $standard->id,
            'room_number' => '301',
            'floor' => 3,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        $suite = RoomType::create([
            'name' => 'Kamar Suite Filter',
            'slug' => 'kamar-suite-filter',
            'base_price' => 700000,
            'weekend_price' => 800000,
            'capacity' => 4,
            'size' => 40,
            'bed_type' => 'King',
            'is_active' => true,
        ]);
        $suite->amenities()->attach([$wifi->id, $tub->id]);
        Room::create([
            'room_type_id' => $suite->id,
            'room_number' => '401',
            'floor' => 4,
            'status' => Room::STATUS_AVAILABLE,
        ]);
        Room::create([
            'room_type_id' => $suite->id,
            'room_number' => '402',
            'floor' => 4,
            'status' => Room::STATUS_AVAILABLE,
        ]);

        // Filter fasilitas harus cocok SEMUA fasilitas (AND): pilih Wi-Fi + Bathtub hanya tampilkan Suite.
        $this->get('/rooms?amenities[]='.$wifi->id.'&amenities[]='.$tub->id)
            ->assertOk()
            ->assertSee('Kamar Suite Filter')
            ->assertDontSee('Kamar Standar Filter');

        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();

        // Filter jumlah kamar = 2 menyembunyikan tipe yang hanya punya 1 unit kosong.
        $this->get("/rooms?check_in_date={$checkIn}&check_out_date={$checkOut}&rooms=2")
            ->assertOk()
            ->assertSee('Kamar Suite Filter')
            ->assertDontSee('Kamar Standar Filter');

        // Filter jumlah dewasa = 4 (1 kamar) menyembunyikan kamar kapasitas 2.
        $this->get("/rooms?check_in_date={$checkIn}&check_out_date={$checkOut}&rooms=1&adults=4")
            ->assertOk()
            ->assertSee('Kamar Suite Filter')
            ->assertDontSee('Kamar Standar Filter');
    }

    public function test_total_kategori_tetap_utuh_dan_unit_terpakai_atau_perbaikan_dinonaktifkan(): void
    {
        $type = RoomType::create([
            'name' => 'Kamar Tetap 4',
            'slug' => 'kamar-tetap-4',
            'base_price' => 350000,
            'weekend_price' => 425000,
            'capacity' => 2,
            'size' => 22,
            'bed_type' => 'Twin',
            'is_active' => true,
        ]);

        $r1 = Room::create(['room_type_id' => $type->id, 'room_number' => '101', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE]);
        $r2 = Room::create(['room_type_id' => $type->id, 'room_number' => '102', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE]);
        Room::create(['room_type_id' => $type->id, 'room_number' => '103', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE]);
        Room::create(['room_type_id' => $type->id, 'room_number' => '104', 'floor' => 1, 'status' => Room::STATUS_MAINTENANCE]);

        $checkIn = now()->addDays(3)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $booking = Booking::create([
            'booking_code' => 'BK-UNIT-USED',
            'customer_name' => 'Tamu Uji', 'customer_email' => 'uji@test.id', 'customer_phone' => '0812000',
            'check_in_date' => $checkIn, 'check_out_date' => $checkOut,
            'total_nights' => 2, 'adults' => 1, 'children' => 0,
            'status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_PAID,
            'payment_scheme' => Booking::SCHEME_FULL, 'subtotal' => 700000, 'total_amount' => 700000,
        ]);

        BookingDetail::create([
            'booking_id' => $booking->id,
            'room_type_id' => $type->id,
            'quantity' => 1,
            'room_id' => $r1->id,
            'price_per_night' => [['date' => $checkIn, 'type' => 'weekday', 'price' => 350000]],
        ]);

        // Katalog tetap menampilkan 2 / 4 (bukan 2 / 3 atau 2 / 2).
        $this->get('/rooms?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee('Tersedia 2 / 4 kamar');

        // Halaman detail menampilkan ke-4 kamar, dengan 101 Terpakai & 104 Perbaikan (disabled).
        $this->get('/rooms/kamar-tetap-4?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee('Tersedia 2 / 4')
            ->assertSee('Kamar 101')
            ->assertSee('Terpakai')
            ->assertSee('Kamar 104')
            ->assertSee('Perbaikan')
            ->assertSee('Kamar '.$r2->room_number);
    }

    public function test_review_seeder_mengisi_ulasan_dummy_di_beranda(): void
    {
        $this->seed(\Database\Seeders\ReviewSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Siti Rahmawati')
            ->assertDontSee('Belum ada ulasan');
    }

    public function test_pengunjung_bisa_menambahkan_ulasan_di_beranda(): void
    {
        $this->post(route('reviews.store'), [
            'guest_name' => 'Fajar Nugroho',
            'stay_info' => 'Suite Room',
            'rating' => 5,
            'comment' => 'Pelayanan sangat ramah, kolam renang bersih, dan kamar wangi.',
        ])
            ->assertRedirect(route('home').'#ulasan')
            ->assertSessionHas('review_success');

        $this->assertDatabaseHas('reviews', [
            'guest_name' => 'Fajar Nugroho',
            'stay_info' => 'Suite Room',
            'rating' => 5,
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Fajar Nugroho')
            ->assertSee('Pelayanan sangat ramah, kolam renang bersih, dan kamar wangi.');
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
