<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Test pembayaran manual & webhook gateway (PRD-Backend.md §3.4, §6.1).
 */
class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $payments;
    private User $user;
    private RoomType $roomType;
    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->payments = app(PaymentService::class);

        $this->user = User::factory()->create([
            'email' => 'tamu@test.id', 'phone' => '081200000000', 'role' => User::ROLE_GUEST,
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

        $this->booking = app(BookingService::class)->createBooking([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => '2026-12-10',
            'check_out_date' => '2026-12-12',
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'customer_name' => $this->user->name,
            'customer_email' => $this->user->email,
            'customer_phone' => $this->user->phone,
            'payment_scheme' => Booking::SCHEME_FULL,
            'addons' => [],
        ], $this->user->id);
    }

    public function test_unggah_bukti_manual_menyimpan_file_privat_dan_set_waiting_verification(): void
    {
        Storage::fake('local');

        $payment = $this->payments->submitManualPayment(
            $this->booking,
            UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ['sender_name' => 'Budi', 'sender_bank' => 'BCA']
        );

        $this->assertSame(Payment::TYPE_MANUAL, $payment->payment_type);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame('transfer', $payment->payment_method);
        $this->assertStringStartsWith('payment-proofs/', $payment->proof_file);
        Storage::disk('local')->assertExists($payment->proof_file);

        $this->booking->refresh();
        $this->assertSame(Booking::STATUS_WAITING_VERIFICATION, $this->booking->status);
        $this->assertSame(Booking::PAYMENT_WAITING_VERIFICATION, $this->booking->payment_status);
    }

    public function test_unggah_bukti_ditolak_bila_booking_tidak_menunggu_pembayaran(): void
    {
        $this->booking->update(['status' => Booking::STATUS_CONFIRMED]);

        $this->expectException(InvalidArgumentException::class);

        $this->payments->submitManualPayment(
            $this->booking,
            UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ['sender_name' => 'Budi', 'sender_bank' => 'BCA']
        );
    }

    public function test_webhook_settlement_mengonfirmasi_booking_dan_idempoten(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $payload = $this->webhookPayload($this->booking, 'settlement', 'trx-123');

        $this->postJson('/api/payments/webhook', $payload)->assertOk();

        $this->booking->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->status);
        $this->assertSame(Booking::PAYMENT_PAID, $this->booking->payment_status);
        $this->assertSame(1, Payment::where('booking_id', $this->booking->id)->count());

        // Replay webhook: tidak boleh menggandakan pembayaran.
        $this->postJson('/api/payments/webhook', $payload)->assertOk();
        $this->assertSame(1, Payment::where('booking_id', $this->booking->id)->count());
        $this->assertSame(1, Payment::where('transaction_id', 'trx-123')->count());
    }

    public function test_webhook_dp_menandai_dp_paid(): void
    {
        $this->booking->update([
            'payment_scheme' => Booking::SCHEME_DP,
            'dp_amount' => 429000,
            'remaining_amount' => 429000,
        ]);

        config(['booking.midtrans_server_key' => 'test-key']);

        $this->postJson('/api/payments/webhook', $this->webhookPayload($this->booking, 'settlement', 'trx-dp'))
            ->assertOk();

        $this->assertSame(Booking::PAYMENT_DP_PAID, $this->booking->refresh()->payment_status);
    }

    public function test_webhook_signature_salah_ditolak_401(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $payload = $this->webhookPayload($this->booking, 'settlement', 'trx-404');
        $payload['signature_key'] = 'palsu';

        $this->postJson('/api/payments/webhook', $payload)->assertStatus(401);

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $this->booking->refresh()->status);
    }

    public function test_webhook_pending_tidak_mengonfirmasi_booking(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $this->postJson('/api/payments/webhook', $this->webhookPayload($this->booking, 'pending', 'trx-pending'))
            ->assertOk();

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $this->booking->refresh()->status);
        $this->assertDatabaseHas('payments', ['transaction_id' => 'trx-pending', 'status' => Payment::STATUS_PENDING]);
    }

    /**
     * Payload Midtrans lengkap dengan signature sha512 yang valid.
     *
     * @return array<string, string>
     */
    private function webhookPayload(Booking $booking, string $status, string $transactionId): array
    {
        $gross = number_format((float) $booking->total_amount, 2, '.', '');

        return [
            'order_id' => $booking->booking_code,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_id' => $transactionId,
            'transaction_status' => $status,
            'payment_type' => 'qris',
            'signature_key' => hash('sha512', $booking->booking_code.'200'.$gross.'test-key'),
        ];
    }
}
