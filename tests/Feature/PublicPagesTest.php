<?php

namespace Tests\Feature;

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
            ->assertSee('Sisa 1 kamar');

        $this->get('/rooms/'.$roomType->slug.'?check_in_date='.$checkIn.'&check_out_date='.$checkOut)
            ->assertOk()
            ->assertSee($roomType->name)
            ->assertSee('Weekend');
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
