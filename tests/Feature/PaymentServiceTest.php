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
use Illuminate\Support\Facades\Http;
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

    public function test_webhook_pending_lalu_settlement_id_sama_mengonfirmasi_booking(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        // Midtrans mengirim pending lebih dulu, lalu settlement dengan transaction_id sama.
        $this->postJson('/api/payments/webhook', $this->webhookPayload($this->booking, 'pending', 'trx-seq'))
            ->assertOk();
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $this->booking->refresh()->status);

        $this->postJson('/api/payments/webhook', $this->webhookPayload($this->booking, 'settlement', 'trx-seq'))
            ->assertOk();

        $this->booking->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->status);
        $this->assertSame(1, Payment::where('booking_id', $this->booking->id)->count());

        // Notifikasi pending yang terlambat tidak boleh menurunkan status final.
        $this->postJson('/api/payments/webhook', $this->webhookPayload($this->booking, 'pending', 'trx-seq'))
            ->assertOk();
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
    }

    public function test_webhook_gross_amount_tanpa_desimal_tetap_valid(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $payload = $this->webhookPayload($this->booking, 'settlement', 'trx-int');
        // Format angka bulat (tanpa ".00") tetap harus lolos verifikasi signature.
        $payload['gross_amount'] = (string) (int) round((float) $this->booking->total_amount);
        $payload['signature_key'] = hash('sha512', $this->booking->booking_code.'200'.$payload['gross_amount'].'test-key');

        $this->postJson('/api/payments/webhook', $payload)->assertOk();

        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
    }

    public function test_webhook_diterima_bila_ditandatangani_key_lain_yang_dikonfigurasi(): void
    {
        // Kasus nyata: key pembuat transaksi (Snap) berbeda dari key yang dipakai
        // Midtrans menandatangani notifikasi. Keduanya harus diterima.
        config([
            'booking.midtrans_server_key' => 'test-key',
            'booking.midtrans_signature_keys' => ['signing-key'],
        ]);

        $payload = $this->webhookPayload($this->booking, 'settlement', 'trx-alt');
        $payload['signature_key'] = hash(
            'sha512',
            $this->booking->booking_code.'200'.$payload['gross_amount'].'signing-key'
        );

        $this->postJson('/api/payments/webhook', $payload)->assertOk();

        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
        $this->assertNull($this->booking->expires_at);
    }

    public function test_check_status_api_memakai_snap_order_id_bersufiks_dan_tutup_pending_lain(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $pendingExtra = $this->booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => $this->booking->total_amount,
            'status' => Payment::STATUS_PENDING,
            'snap_order_id' => $this->booking->booking_code.'-Rabc123',
        ]);

        Http::fake([
            '*/v2/'.$pendingExtra->snap_order_id.'/status' => Http::response([
                'order_id' => $pendingExtra->snap_order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $this->booking->total_amount, 2, '.', ''),
                'transaction_status' => 'settlement',
                'transaction_id' => 'trx-status-sufiks',
                'payment_type' => 'qris',
            ], 200),
            '*' => Http::response(['status_code' => '404'], 404),
        ]);

        // Buka halaman pembayaran — otomatis sinkron ke Status API memakai snap_order_id.
        $this->actingAs($this->user)
            ->get(route('payment.show', $this->booking->booking_code))
            ->assertOk()
            ->assertSee('Pembayaran berhasil');

        $this->booking->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->status);
        $this->assertNull($this->booking->expires_at);
        $this->assertSame(Payment::STATUS_SUCCESS, $pendingExtra->refresh()->status);
    }

    public function test_expire_dan_batal_menutup_payment_pending_agar_tidak_menggantung(): void
    {
        $payment = $this->booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => $this->booking->total_amount,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->booking->update(['expires_at' => now()->subMinute()]);
        $this->artisan('booking:auto-expire')->assertSuccessful();

        $this->assertSame(Booking::STATUS_EXPIRED, $this->booking->refresh()->status);
        $this->assertSame(Payment::STATUS_FAILED, $payment->refresh()->status);
    }

    public function test_webhook_order_tidak_dikenal_tetap_dibalas_200(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        // Notifikasi sah (signature valid) tetapi order bukan milik aplikasi,
        // mis. tombol "test notification" di dashboard Midtrans. Midtrans
        // menganggap non-2xx sebagai URL gagal, jadi harus tetap 200.
        $orderId = 'BK-TIDAK-ADA-'.uniqid();
        $gross = '1000.00';

        $payload = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_id' => 'trx-unknown',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => hash('sha512', $orderId.'200'.$gross.'test-key'),
        ];

        $this->postJson('/api/payments/webhook', $payload)->assertOk();
    }

    public function test_webhook_status_tidak_dikenal_tetap_dibalas_200(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $payload = $this->webhookPayload($this->booking, 'settlement', 'trx-aneh');
        $payload['transaction_status'] = 'status-aneh';
        $payload['signature_key'] = hash(
            'sha512',
            $this->booking->booking_code.'200'.$payload['gross_amount'].'test-key'
        );

        $this->postJson('/api/payments/webhook', $payload)->assertOk();

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $this->booking->refresh()->status);
    }

    public function test_transaksi_gateway_mengirim_url_notifikasi_override(): void
    {
        config([
            'booking.midtrans_server_key' => 'test-key',
            'booking.midtrans_notification_url' => 'https://contoh.test/api/payments/webhook',
        ]);

        Http::fake([
            '*/snap/v1/transactions' => Http::response([
                'token' => 'token-uji',
                'redirect_url' => 'https://contoh.test/pay',
            ], 201),
        ]);

        $this->payments->createGatewayTransaction($this->booking);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/snap/v1/transactions')
                && $request->hasHeader('X-Override-Notification', 'https://contoh.test/api/payments/webhook');
        });
    }

    public function test_token_snap_dipakai_ulang_saat_halaman_dibuka_lagi(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        Http::fake([
            '*/snap/v1/transactions' => Http::response([
                'token' => 'token-sekali',
                'redirect_url' => 'https://contoh.test/pay/1',
            ], 201),
        ]);

        $first = $this->payments->createGatewayTransaction($this->booking);
        $second = $this->payments->createGatewayTransaction($this->booking);

        $this->assertSame('token-sekali', $first->token);
        $this->assertSame('token-sekali', $second->token);
        // Midtrans menolak order_id ganda, jadi Snap hanya dipanggil sekali.
        Http::assertSentCount(1);
    }

    public function test_order_id_terpakai_memakai_sufiks_dan_tetap_memetakan_booking(): void
    {
        config(['booking.midtrans_server_key' => 'test-key']);

        $calls = 0;

        Http::fake([
            '*/snap/v1/transactions' => function () use (&$calls) {
                $calls++;

                if ($calls === 1) {
                    return Http::response([
                        'error_messages' => ['transaction_details.order_id has already been taken'],
                    ], 406);
                }

                return Http::response([
                    'token' => 'token-sufiks',
                    'redirect_url' => 'https://contoh.test/pay/2',
                ], 201);
            },
        ]);

        $data = $this->payments->createGatewayTransaction($this->booking);

        $this->assertSame('token-sufiks', $data->token);
        $this->assertSame(2, $calls);

        $payment = Payment::where('booking_id', $this->booking->id)->latest('id')->first();

        $this->assertStringStartsWith($this->booking->booking_code.'-R', $payment->snap_order_id);

        // Notifikasi untuk order_id bersufiks harus tetap mengenai booking-nya.
        $gross = number_format((float) $this->booking->total_amount, 2, '.', '');

        $payload = [
            'order_id' => $payment->snap_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_id' => 'trx-sufiks',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => hash('sha512', $payment->snap_order_id.'200'.$gross.'test-key'),
        ];

        $this->postJson('/api/payments/webhook', $payload)->assertOk();

        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
        $this->assertNull($this->booking->expires_at);
    }

    public function test_status_api_403_fallback_menggunakan_snap_token_yang_sudah_succeed(): void
    {
        config([
            'booking.midtrans_server_key' => 'test-key',
            'booking.midtrans_is_production' => false,
        ]);

        $payment = $this->booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_QRIS,
            'amount' => $this->booking->total_amount,
            'status' => Payment::STATUS_PENDING,
            'snap_token' => 'snap-tok-409',
            'snap_order_id' => $this->booking->booking_code,
        ]);

        Http::fake([
            '*/v2/'.$this->booking->booking_code.'/status' => Http::response(['error' => 'Access denied'], 403),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-tok-409' => Http::response([
                'error_messages' => ['transaction has been succeed'],
                'locale' => 'en',
            ], 409),
        ]);

        $this->assertTrue($this->payments->checkAndUpdateGatewayStatus($this->booking));

        $this->assertSame(Payment::STATUS_SUCCESS, $payment->refresh()->status);
        $this->assertSame(Payment::METHOD_QRIS, $payment->payment_method);
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
        $this->assertSame(Booking::PAYMENT_PAID, $this->booking->payment_status);
        $this->assertNull($this->booking->expires_at);
    }

    public function test_webhook_pending_lalu_snap_fallback_lalu_settlement_tidak_membuat_baris_dobel(): void
    {
        config([
            'booking.midtrans_server_key' => 'test-key',
            'booking.midtrans_is_production' => false,
        ]);

        $payment = $this->booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => $this->booking->total_amount,
            'status' => Payment::STATUS_PENDING,
            'snap_token' => 'snap-race-1',
            'snap_order_id' => $this->booking->booking_code,
        ]);

        // 1. Webhook pending mengisi transaction_id lebih dulu.
        $pendingPayload = $this->webhookPayload($this->booking, 'pending', 'mid-trx-999');
        $pendingPayload['status_code'] = '201';
        $pendingPayload['signature_key'] = hash('sha512', $this->booking->booking_code.'201'.$pendingPayload['gross_amount'].'test-key');
        $this->postJson('/api/payments/webhook', $pendingPayload)->assertOk();

        // 2. Tamu redirect ke /success -> Status API 403 -> Snap API fallback 409 succeed.
        Http::fake([
            '*/v2/'.$this->booking->booking_code.'/status' => Http::response(['error' => 'Access denied'], 403),
            'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-race-1' => Http::response([
                'error_messages' => ['transaction has been succeed'],
            ], 409),
        ]);
        $this->assertTrue($this->payments->checkAndUpdateGatewayStatus($this->booking->fresh()));

        // 3. Webhook settlement menyusul belakangan.
        $this->postJson('/api/payments/webhook', $this->webhookPayload($this->booking, 'settlement', 'mid-trx-999'))
            ->assertOk();

        $gatewayPayments = Payment::where('booking_id', $this->booking->id)->get();
        $this->assertCount(1, $gatewayPayments);
        $this->assertSame($payment->id, $gatewayPayments->first()->id);
        $this->assertSame(Payment::STATUS_SUCCESS, $gatewayPayments->first()->status);
        $this->assertSame('mid-trx-999', $gatewayPayments->first()->transaction_id);
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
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
