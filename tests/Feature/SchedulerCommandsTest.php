<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReminderJob;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\DailyOccupancySummary;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Scheduler Fase 6: reminder H-1, ringkasan harian, reset housekeeping. */
class SchedulerCommandsTest extends TestCase
{
    use RefreshDatabase;

    private RoomType $roomType;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roomType = RoomType::create([
            'name' => 'Deluxe', 'slug' => 'deluxe',
            'base_price' => 300000, 'weekend_price' => 400000,
            'capacity' => 2, 'size' => 24, 'bed_type' => 'Queen', 'is_active' => true,
        ]);

        $this->room = Room::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => '101', 'floor' => 1, 'status' => Room::STATUS_AVAILABLE,
        ]);
    }

    public function test_reminder_h1_menjadwalkan_job_untuk_check_in_besok(): void
    {
        Queue::fake();

        $tomorrow = $this->booking([
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->artisan('booking:reminder-h1')->assertSuccessful();

        Queue::assertPushed(SendPaymentReminderJob::class, fn ($job) => $job->bookingId === $tomorrow->id);
    }

    public function test_ringkasan_harian_tersimpan_di_daily_occupancy_summaries(): void
    {
        $date = Carbon::today();
        $this->booking([
            'check_in_date' => $date->toDateString(),
            'check_out_date' => $date->copy()->addDay()->toDateString(),
        ]);

        $this->artisan('report:daily-summary', ['--date' => $date->toDateString()])->assertSuccessful();

        $summary = DailyOccupancySummary::whereDate('date', $date->toDateString())->first();

        $this->assertNotNull($summary);
        $this->assertSame(1, $summary->rooms_sold);
        $this->assertSame(1, $summary->rooms_available);

        $this->assertGreaterThan(0, (float) $summary->revenue);
    }

    public function test_reset_housekeeping_menandai_kamar_lewat_check_out_sebagai_dirty(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);

        $booking = $this->booking([
            'check_in_date' => now()->subDays(2)->toDateString(),
            'check_out_date' => now()->toDateString(),
        ], Booking::STATUS_CHECKED_IN);

        $booking->details()->first()->update(['room_id' => $this->room->id]);
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);

        $this->artisan('housekeeping:daily-reset')->assertSuccessful();

        $this->assertSame(Room::STATUS_DIRTY, $this->room->fresh()->status);
        $this->assertSame(1, RoomStatusLog::where('room_id', $this->room->id)->count());
    }

    public function test_schedule_list_menampilkan_empat_command(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('booking:auto-expire', $output);
        $this->assertStringContainsString('booking:reminder-h1', $output);
        $this->assertStringContainsString('report:daily-summary', $output);
        $this->assertStringContainsString('housekeeping:daily-reset', $output);
    }

    /** @param array<string, mixed> $overrides */
    private function booking(array $overrides = [], string $status = Booking::STATUS_CONFIRMED): Booking
    {
        $booking = Booking::create(array_merge([
            'booking_code' => 'BK-TEST-'.strtoupper(substr(md5(uniqid()), 0, 6)),
            'customer_name' => 'Tamu Scheduler',
            'customer_email' => 'scheduler@test.id',
            'customer_phone' => '081200000003',
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDay()->toDateString(),
            'total_nights' => 1,
            'adults' => 2,
            'children' => 0,
            'status' => $status,
            'payment_status' => Booking::PAYMENT_PAID,
            'payment_scheme' => Booking::SCHEME_FULL,
            'subtotal' => 330000,
            'addon_total' => 0,
            'discount_amount' => 0,
            'tax_amount' => 30000,
            'total_amount' => 330000,
            'dp_amount' => 330000,
            'remaining_amount' => 0,
        ], $overrides));

        BookingDetail::create([
            'booking_id' => $booking->id,
            'room_type_id' => $this->roomType->id,
            'quantity' => 1,
            'price_per_night' => [['date' => $booking->check_in_date->toDateString(), 'type' => 'weekday', 'price' => 300000]],
        ]);

        return $booking;
    }
}
