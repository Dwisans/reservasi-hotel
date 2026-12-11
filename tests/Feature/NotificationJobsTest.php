<?php

namespace Tests\Feature;

use App\Jobs\SendBookingVoucherJob;
use App\Jobs\SendPaymentReminderJob;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Queue Fase 6: E-Voucher dan WhatsApp tidak boleh membatalkan transaksi. */
class NotificationJobsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private RoomType $roomType;
    private User $guest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->guest = User::factory()->create(['role' => User::ROLE_GUEST]);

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

    public function test_verifikasi_pembayaran_menjadwalkan_email_e_voucher(): void
    {
        Queue::fake();

        $booking = $this->pendingBooking();

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_TRANSFER,
            'amount' => (float) $booking->total_amount,
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->verifyManualPayment($payment, 'approve', null, $this->admin->id);

        Queue::assertPushed(SendBookingVoucherJob::class, fn ($job) => $job->bookingId === $booking->id);
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->fresh()->status);
    }

    public function test_penolakan_pembayaran_tidak_mengirim_e_voucher(): void
    {
        Queue::fake();

        $booking = $this->pendingBooking();

        $payment = $booking->payments()->create([
            'payment_type' => Payment::TYPE_MANUAL,
            'payment_method' => Payment::METHOD_TRANSFER,
            'amount' => (float) $booking->total_amount,
            'status' => Payment::STATUS_PENDING,
        ]);

        app(PaymentService::class)->verifyManualPayment($payment, 'reject', 'Bukti tidak jelas', $this->admin->id);

        Queue::assertNotPushed(SendBookingVoucherJob::class);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->fresh()->status);
    }

    public function test_reminder_booking_meneruskan_pesan_ke_job_whatsapp(): void
    {
        Queue::fake();

        $booking = $this->pendingBooking();
        $booking->update([
            'status' => Booking::STATUS_CONFIRMED,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
        ]);

        (new SendPaymentReminderJob($booking->id))->handle();

        Queue::assertPushed(SendWhatsAppNotificationJob::class, function ($job) use ($booking) {
            return $job->phone === $booking->customer_phone
                && str_contains($job->message, $booking->booking_code);
        });
    }

    private function pendingBooking(): Booking
    {
        return app(\App\Services\BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(6)->toDateString(),
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => 'Tamu Notifikasi',
            'customer_email' => 'notifikasi@test.id',
            'customer_phone' => '081200000004',
        ], $this->guest->id);
    }
}
