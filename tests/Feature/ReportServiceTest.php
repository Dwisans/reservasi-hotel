<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Agregasi laporan: pendapatan, okupansi, dan pendapatan per tipe kamar. */
class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReportService $reports;
    private RoomType $roomType;
    private Booking $booking;
    private Carbon $checkIn;
    private Carbon $checkOut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reports = app(ReportService::class);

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

        $user = User::factory()->create(['role' => User::ROLE_GUEST]);

        // Selasa & Rabu agar tarif weekday (tidak bergantung akhir pekan).
        $this->checkIn = Carbon::today()->next(Carbon::TUESDAY);
        $this->checkOut = $this->checkIn->copy()->addDays(2);

        $this->booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => $this->checkIn->toDateString(),
            'check_out_date' => $this->checkOut->toDateString(),
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => 'Tamu Laporan',
            'customer_email' => 'laporan@test.id',
            'customer_phone' => '081200000001',
        ], $user->id);

        $this->booking->update(['status' => Booking::STATUS_CONFIRMED, 'payment_status' => Booking::PAYMENT_PAID]);
    }

    public function test_pendapatan_harian_dikelompokkan_per_tanggal_check_in(): void
    {
        $rows = $this->reports->dailyRevenue($this->checkIn, $this->checkOut->copy()->subDay());

        $this->assertCount(2, $rows);
        $this->assertSame((float) $this->booking->total_amount, $rows[0]['revenue']);
        $this->assertSame(1, $rows[0]['bookings']);
        $this->assertSame(0.0, $rows[1]['revenue']);
    }

    public function test_okupansi_adalah_kamar_terjual_dibagi_tersedia(): void
    {
        // 1 dari 2 kamar terisi selama dua malam.
        $occupancy = $this->reports->occupancyRate($this->checkIn, $this->checkOut->copy()->subDay());

        $this->assertSame(2, $occupancy['sold_nights']);
        $this->assertSame(4, $occupancy['available_nights']);
        $this->assertSame(50.0, $occupancy['average']);
        $this->assertSame(50.0, $occupancy['days'][0]['rate']);
    }

    public function test_pendapatan_per_tipe_kamar_memakai_harga_per_malam(): void
    {
        $rows = $this->reports->revenueByRoomType($this->checkIn, $this->checkOut);

        $this->assertCount(1, $rows);
        $this->assertSame('Deluxe', $rows[0]['room_type']);
        $this->assertSame((float) $this->booking->subtotal, $rows[0]['revenue']);
        $this->assertSame(2, $rows[0]['room_nights']);
    }

    public function test_ringkasan_konsisten_dengan_detail_laporan(): void
    {
        $summary = $this->reports->summary($this->checkIn, $this->checkOut->copy()->subDay());

        $this->assertSame((float) $this->booking->total_amount, $summary['revenue']);
        $this->assertSame(1, $summary['bookings']);
        $this->assertSame(50.0, $summary['occupancy']);
        $this->assertSame(2.0, $summary['avg_nights']);
    }
}
