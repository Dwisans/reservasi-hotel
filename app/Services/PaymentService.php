<?php

namespace App\Services;

use App\Exceptions\InvalidWebhookSignatureException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Pembayaran manual & gateway (PRD-Backend.md §3.4, §6.1).
 *
 * Catatan implementasi:
 * - Bukti transfer disimpan di disk `local` (storage/app/private), bukan `public`.
 * - Webhook idempoten: `transaction_id` yang sudah ada tidak diproses ulang.
 * - Verifikasi pembayaran manual oleh staf baru ada di Fase 5.
 */
class PaymentService
{
    public function __construct(private BookingService $bookings) {}

    /** Nominal yang harus dibayar sekarang (lunas atau DP 50%). */
    public function amountDue(Booking $booking): float
    {
        return (float) ($booking->payment_scheme === Booking::SCHEME_DP
            ? $booking->dp_amount
            : $booking->total_amount);
    }

    /**
     * Verifikasi pembayaran manual oleh staf (PRD-Backend.md §3.4).
     *
     * - `approve` → payment `success`, booking `confirmed`, status bayar sesuai skema.
     * - `reject` → payment `rejected`, booking kembali `pending_payment` (timer tetap).
     *
     * @throws InvalidArgumentException
     */
    public function verifyManualPayment(
        Payment $payment,
        string $decision,
        ?string $notes = null,
        ?int $byUserId = null
    ): Payment {
        $result = DB::transaction(function () use ($payment, $decision, $notes, $byUserId) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->payment_type !== Payment::TYPE_MANUAL || $payment->status !== Payment::STATUS_PENDING) {
                throw new InvalidArgumentException('Hanya pembayaran manual yang menunggu verifikasi dapat diproses.');
            }

            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
            $staffId = $byUserId ?? Auth::id();
            $oldStatus = $booking->status;

            if ($decision === 'approve') {
                $payment->update([
                    'status' => Payment::STATUS_SUCCESS,
                    'verified_by' => $staffId,
                    'verified_at' => now(),
                    'notes' => $notes ?? $payment->notes,
                ]);

                $booking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                    'payment_status' => $booking->payment_scheme === Booking::SCHEME_DP
                        ? Booking::PAYMENT_DP_PAID
                        : Booking::PAYMENT_PAID,
                    'expires_at' => null,
                ]);

                // Tutup pembayaran pending lain pada booking yang sama agar tidak menggantung di menu pembayaran.
                $booking->payments()
                    ->where('id', '!=', $payment->id)
                    ->where('status', Payment::STATUS_PENDING)
                    ->update([
                        'status' => Payment::STATUS_FAILED,
                        'notes' => 'Digantikan oleh pembayaran manual yang disetujui.',
                    ]);

                $this->bookings->logStatus($booking, $oldStatus, Booking::STATUS_CONFIRMED, $staffId, 'Pembayaran manual disetujui.');
            } elseif ($decision === 'reject') {
                if (blank($notes)) {
                    throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
                }

                $payment->update([
                    'status' => Payment::STATUS_REJECTED,
                    'verified_by' => $staffId,
                    'verified_at' => now(),
                    'notes' => $notes,
                ]);

                $booking->update([
                    'status' => Booking::STATUS_PENDING_PAYMENT,
                    'payment_status' => Booking::PAYMENT_UNPAID,
                ]);

                $this->bookings->logStatus($booking, $oldStatus, Booking::STATUS_PENDING_PAYMENT, $staffId, 'Pembayaran manual ditolak: '.$notes);
            } else {
                throw new InvalidArgumentException('Keputusan verifikasi tidak dikenal.');
            }

            return $payment->fresh('booking');
        });

        return $result;
    }

    /**
     * Membuat transaksi Midtrans Snap. Mengembalikan token & redirect URL.
     * Dipakai halaman pembayaran pada tab gateway (Fase 3 Frontend).
     *
     * @throws RuntimeException bila kredensial gateway belum diisi
     */
    public function createGatewayTransaction(Booking $booking): object
    {
        $serverKey = (string) config('booking.midtrans_server_key');

        if ($serverKey === '') {
            throw new RuntimeException('Payment gateway belum dikonfigurasi (MIDTRANS_SERVER_KEY kosong).');
        }

        // Baris pembayaran gateway yang masih menunggu dipakai ulang agar tidak
        // menumpuk saat halaman pembayaran dibuka beberapa kali.
        $payment = $booking->payments()
            ->where('payment_type', Payment::TYPE_GATEWAY)
            ->where('status', Payment::STATUS_PENDING)
            ->latest()
            ->first();

        // Midtrans menolak order_id yang dibuat dua kali, jadi token yang sudah
        // ada dipakai ulang apa adanya.
        if ($payment !== null && filled($payment->snap_token)) {
            return (object) [
                'token' => $payment->snap_token,
                'redirect_url' => $payment->snap_redirect_url,
            ];
        }

        $baseUrl = config('booking.midtrans_is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $orderId = $booking->booking_code;

        $response = $this->requestSnapTransaction($serverKey, $baseUrl, $orderId, $booking);

        // Order lama mungkin sudah pernah dibuat di Midtrans tanpa token
        // tersimpan. Pakai order_id bercabang agar pembayaran tetap bisa jalan.
        if ($response->failed() && $this->isOrderIdTaken($response)) {
            $orderId = $booking->booking_code.'-R'.Str::lower(Str::random(6));

            $response = $this->requestSnapTransaction($serverKey, $baseUrl, $orderId, $booking);
        }

        if ($response->failed()) {
            $errorMessage = $response->json('error_messages.0')
                ?? $response->json('status_message')
                ?? 'HTTP '.$response->status();

            throw new RuntimeException('Midtrans menolak transaksi: '.$errorMessage);
        }

        $payload = $response->json();

        $attributes = [
            'payment_method' => Payment::METHOD_VA,
            'amount' => $this->amountDue($booking),
            'status' => Payment::STATUS_PENDING,
            'notes' => 'Menunggu pembayaran gateway.',
            'snap_token' => $payload['token'] ?? null,
            'snap_order_id' => $orderId,
            'snap_redirect_url' => $payload['redirect_url'] ?? null,
        ];

        if ($payment !== null) {
            $payment->update($attributes);
        } else {
            $booking->payments()->create($attributes + [
                'payment_type' => Payment::TYPE_GATEWAY,
            ]);
        }

        return (object) [
            'token' => $payload['token'] ?? null,
            'redirect_url' => $payload['redirect_url'] ?? null,
        ];
    }

    /**
     * Kirim permintaan pembuatan transaksi Snap untuk satu `order_id`.
     */
    private function requestSnapTransaction(
        string $serverKey,
        string $baseUrl,
        string $orderId,
        Booking $booking
    ): \Illuminate\Http\Client\Response {
        $redirectUrl = url(route('payment.success', $booking->booking_code));

        // Arahkan notifikasi langsung ke endpoint kita per transaksi, sehingga
        // tidak bergantung pada setelan URL di dashboard Midtrans.
        $notificationUrl = trim((string) config('booking.midtrans_notification_url'));

        $request = Http::withBasicAuth($serverKey, '')->acceptJson();

        if ($notificationUrl !== '') {
            $request = $request->withHeaders([
                'X-Override-Notification' => $notificationUrl,
            ]);
        }

        try {
            return $request->post($baseUrl.'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => (int) round($this->amountDue($booking)),
                ],
                'customer_details' => [
                    'first_name' => $booking->customer_name,
                    'email' => $booking->customer_email,
                    'phone' => $booking->customer_phone,
                ],
                'callbacks' => [
                    'finish' => $redirectUrl,
                ],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Gagal menghubungi Midtrans: '.$e->getMessage());
        }
    }

    /** Apakah respons Snap menolak karena `order_id` sudah dipakai? */
    private function isOrderIdTaken(\Illuminate\Http\Client\Response $response): bool
    {
        $body = strtolower($response->body());

        return str_contains($body, 'already been taken')
            || str_contains($body, 'order_id has already');
    }

    /**
     * Webhook gateway (route #53). Idempoten berdasarkan `transaction_id`.
     *
     * Notifikasi dengan signature valid tetapi tidak relevan (order tidak
     * dikenal / status tak dikenal) hanya dicatat, tidak melempar error —
     * Midtrans menganggap respons non-2xx sebagai kegagalan pengiriman.
     *
     * @throws InvalidWebhookSignatureException
     */
    public function handleWebhook(array $payload): void
    {
        $this->verifySignature($payload);

        $this->applyGatewayNotification($payload);
    }

    /**
     * Terapkan notifikasi gateway ke pembayaran & booking (tanpa verifikasi
     * signature). Pemanggil sudah dipercaya: webhook setelah signature valid,
     * atau Status API Midtrans yang terautentikasi Basic Auth.
     */
    private function applyGatewayNotification(array $payload): void
    {
        $transactionId = (string) ($payload['transaction_id'] ?? '');

        $orderId = (string) ($payload['order_id'] ?? '');

        $booking = Booking::where('booking_code', $orderId)->first();

        // order_id bisa memakai sufiks `-Rxxxxxx` bila order_id dasar sudah
        // terpakai di Midtrans; tetap dipetakan ke booking yang sama.
        if ($booking === null && preg_match('/^(.+)-R[0-9a-z]{4,}$/i', $orderId, $matches)) {
            $booking = Booking::where('booking_code', $matches[1])->first();
        }

        if ($booking === null) {
            // Notifikasi sah dari gateway (signature sudah lolos) tetapi bukan
            // milik booking kita. Cukup dicatat; pemanggil tetap membalas 200
            // agar Midtrans berhenti mengulang dan tidak melaporkan URL gagal.
            Log::warning('Notifikasi gateway untuk order tidak dikenal: '.($orderId !== '' ? $orderId : '-'));

            return;
        }

        $gatewayStatus = (string) ($payload['transaction_status'] ?? '');

        $paymentStatus = match ($gatewayStatus) {
            'settlement', 'capture' => Payment::STATUS_SUCCESS,
            'pending' => Payment::STATUS_PENDING,
            'deny', 'expire', 'cancel' => Payment::STATUS_FAILED,
            default => null,
        };

        if ($paymentStatus === null) {
            Log::warning('Status transaksi gateway tidak dikenal: '.$gatewayStatus, [
                'order_id' => $payload['order_id'] ?? null,
            ]);

            return;
        }

        DB::transaction(function () use ($booking, $payload, $transactionId, $paymentStatus, $gatewayStatus) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            // Cari pembayaran gateway: utamakan yang sudah punya transaction_id sama,
            // lalu cocokkan snap_order_id, lalu jatuh ke baris pending (transaction_id masih null).
            $payment = null;
            $orderId = (string) ($payload['order_id'] ?? '');

            if ($transactionId !== '') {
                $payment = $booking->payments()
                    ->where('payment_type', Payment::TYPE_GATEWAY)
                    ->where('transaction_id', $transactionId)
                    ->latest()
                    ->first();
            }

            if ($payment === null && $orderId !== '') {
                $payment = $booking->payments()
                    ->where('payment_type', Payment::TYPE_GATEWAY)
                    ->where('snap_order_id', $orderId)
                    ->orderByRaw("CASE status WHEN 'success' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
                    ->latest('id')
                    ->first();
            }

            if ($payment === null) {
                $payment = $booking->payments()
                    ->where('payment_type', Payment::TYPE_GATEWAY)
                    ->whereNull('transaction_id')
                    ->latest()
                    ->first();
            }

            // Sukses bersifat final: abaikan notifikasi status lain sesudahnya.
            if ($payment !== null
                && $payment->status === Payment::STATUS_SUCCESS
                && $paymentStatus !== Payment::STATUS_SUCCESS) {
                return false;
            }

            // Replay sejati: status final yang sama tidak diproses ulang.
            // Bila webhook resmi tiba menyusul fallback Snap ('snap-...'), lengkapi metadata pada baris yang sama.
            if ($payment !== null
                && $payment->status === $paymentStatus
                && in_array($payment->status, [Payment::STATUS_SUCCESS, Payment::STATUS_FAILED], true)) {
                if ($paymentStatus === Payment::STATUS_SUCCESS
                    && $transactionId !== ''
                    && ! str_starts_with($transactionId, 'snap-')
                    && ($payment->transaction_id === null || str_starts_with((string) $payment->transaction_id, 'snap-'))) {
                    $payment->update([
                        'transaction_id' => $transactionId,
                        'payment_method' => $this->mapPaymentMethod($payload),
                    ]);
                }

                return false;
            }

            $attributes = [
                'transaction_id' => $transactionId !== '' ? $transactionId : $payment?->transaction_id,
                'payment_method' => $this->mapPaymentMethod($payload),
                'amount' => (float) ($payload['gross_amount'] ?? $this->amountDue($booking)),
                'status' => $paymentStatus,
                'notes' => 'Status gateway: '.$gatewayStatus,
            ];

            if ($payment !== null) {
                $payment->update($attributes);
            } else {
                $payment = $booking->payments()->create($attributes + [
                    'payment_type' => Payment::TYPE_GATEWAY,
                    'snap_order_id' => $orderId !== '' ? $orderId : null,
                ]);
            }

            // Hanya settlement/capture yang mengonfirmasi booking.
            if ($paymentStatus !== Payment::STATUS_SUCCESS) {
                return false;
            }

            // Pastikan tidak ada pembayaran gateway pending lain yang menggantung pada booking ini.
            $booking->payments()
                ->where('id', '!=', $payment->id)
                ->where('payment_type', Payment::TYPE_GATEWAY)
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_FAILED,
                    'notes' => 'Digantikan oleh transaksi gateway yang berhasil.',
                ]);

            // Hanya booking yang masih menunggu pembayaran/verifikasi yang boleh dikonfirmasi
            // (jangan hidupkan ulang booking yang sudah dibatalkan/kedaluwarsa).
            if (! in_array($booking->status, [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
            ], true)) {
                return false;
            }

            $oldStatus = $booking->status;

            $booking->update([
                'status' => Booking::STATUS_CONFIRMED,
                'payment_status' => $booking->payment_scheme === Booking::SCHEME_DP
                    ? Booking::PAYMENT_DP_PAID
                    : Booking::PAYMENT_PAID,
                'expires_at' => null,
            ]);

            $this->bookings->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CONFIRMED,
                null,
                'Pembayaran gateway berhasil ('.$gatewayStatus.').'
            );

            return true;
        });
    }

    /**
     * Verifikasi status transaksi gateway lewat Midtrans Status API.
     * Dipakai saat pengguna kembali ke halaman sukses setelah pembayaran
     * (callbacks.finish), sehingga booking terkonfirmasi meskipun webhook
     * dari Midtrans belum sampai (mis. ngrok belum dijalankan).
     */
    public function checkAndUpdateGatewayStatus(Booking $booking): bool
    {
        $serverKey = (string) config('booking.midtrans_server_key');

        if ($serverKey === '') {
            Log::warning('Midtrans server key belum dikonfigurasi, verifikasi gateway dilewati.');

            return false;
        }

        $baseUrl = config('booking.midtrans_is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        $orderIds = $booking->payments()
            ->where('payment_type', Payment::TYPE_GATEWAY)
            ->whereNotNull('snap_order_id')
            ->orderByDesc('id')
            ->pluck('snap_order_id')
            ->push($booking->booking_code)
            ->filter()
            ->unique()
            ->values();

        $coreApiBlocked = false;

        foreach ($orderIds as $orderId) {
            try {
                $response = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->get($baseUrl.'/v2/'.$orderId.'/status');

                if ($response->status() === 404) {
                    continue;
                }

                if ($response->failed()) {
                    if ($response->status() === 403) {
                        $coreApiBlocked = true;
                    }

                    Log::warning('Midtrans Status API gagal untuk '.$orderId.': HTTP '.$response->status());

                    continue;
                }

                $data = $response->json();
                $gatewayStatus = (string) ($data['transaction_status'] ?? '');

                Log::info('Midtrans status '.$orderId.': '.$gatewayStatus);

                if (! in_array($gatewayStatus, ['settlement', 'capture', 'deny', 'expire', 'cancel'], true)) {
                    continue;
                }

                $this->applyGatewayNotification([
                    'order_id' => $orderId,
                    'status_code' => (string) ($data['status_code'] ?? '200'),
                    'gross_amount' => (string) ($data['gross_amount'] ?? $this->amountDue($booking)),
                    'transaction_status' => $gatewayStatus,
                    'transaction_id' => $data['transaction_id'] ?? null,
                    'payment_type' => $data['payment_type'] ?? '',
                ]);

                if (in_array($gatewayStatus, ['settlement', 'capture'], true)) {
                    Log::info('Booking '.$booking->booking_code.' dikonfirmasi via Status API Midtrans ('.$orderId.').');

                    return true;
                }
            } catch (\Throwable $e) {
                // Best-effort: gagal verifikasi tidak boleh mengganggu halaman sukses.
                Log::warning('Gagal verifikasi gateway '.$orderId.': '.$e->getMessage());
            }
        }

        if ($coreApiBlocked) {
            return $this->confirmViaSnapToken($booking, $serverKey);
        }

        return false;
    }

    /**
     * Fallback saat Midtrans Core Status API (/v2/.../status) menolak akses (HTTP 403).
     * Mengueri Snap API berdasarkan `snap_token`: Midtrans mengembalikan HTTP 409
     * ("transaction has been succeed") apabila transaksi pada token tersebut sudah lunas.
     */
    private function confirmViaSnapToken(Booking $booking, string $serverKey): bool
    {
        $snapBaseUrl = config('booking.midtrans_is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $pendingGatewayPayments = $booking->payments()
            ->where('payment_type', Payment::TYPE_GATEWAY)
            ->where('status', Payment::STATUS_PENDING)
            ->whereNotNull('snap_token')
            ->orderByDesc('id')
            ->get();

        foreach ($pendingGatewayPayments as $payment) {
            try {
                $response = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->get($snapBaseUrl.'/snap/v1/transactions/'.$payment->snap_token);

                if ($response->status() !== 409) {
                    continue;
                }

                $messages = strtolower(implode(' ', (array) ($response->json('error_messages') ?? [])));

                if (! str_contains($messages, 'transaction has been succeed')) {
                    continue;
                }

                $midtransType = match ($payment->payment_method) {
                    Payment::METHOD_QRIS => 'qris',
                    Payment::METHOD_EWALLET => 'gopay',
                    default => 'bank_transfer',
                };

                $this->applyGatewayNotification([
                    'order_id' => $payment->snap_order_id ?: $booking->booking_code,
                    'status_code' => '200',
                    'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
                    'transaction_status' => 'settlement',
                    'transaction_id' => $payment->transaction_id ?: 'snap-'.$payment->snap_token,
                    'payment_type' => $midtransType,
                ]);

                Log::info('Booking '.$booking->booking_code.' dikonfirmasi via fallback Snap API Midtrans.');

                return true;
            } catch (\Throwable $e) {
                Log::warning('Gagal fallback Snap token '.$payment->snap_token.': '.$e->getMessage());
            }
        }

        return false;
    }

    /**
     * Signature Midtrans: sha512(order_id + status_code + gross_amount + server_key).
     *
     * Key yang dipakai Midtrans menandatangani notifikasi bisa berbeda dari key
     * yang dipakai membuat transaksi (mis. key sempat dirotasi di dashboard).
     * Karena itu server key dan `midtrans_signature_keys` sama-sama diuji.
     */
    private function verifySignature(array $payload): void
    {
        $serverKey = (string) config('booking.midtrans_server_key');
        $extraKeys = (array) config('booking.midtrans_signature_keys', []);

        $keys = array_values(array_unique(array_filter(array_merge([$serverKey], $extraKeys))));

        if ($keys === []) {
            throw new InvalidWebhookSignatureException('Gateway belum dikonfigurasi.');
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        // Midtrans mengirim gross_amount sebagai string (mis. "150000.00").
        // Uji beberapa varian format agar cocok meski beda desimal/pembulatan.
        $variants = array_unique(array_filter([
            $grossAmount,
            is_numeric($grossAmount) ? (string) (int) round((float) $grossAmount) : null,
            is_numeric($grossAmount) ? number_format((float) $grossAmount, 2, '.', '') : null,
        ], fn ($value) => $value !== null));

        foreach ($keys as $key) {
            foreach ($variants as $amount) {
                $expected = hash('sha512', $orderId.$statusCode.$amount.$key);

                if (hash_equals($expected, $signature)) {
                    return;
                }
            }
        }

        Log::warning('Signature webhook tidak cocok untuk '.$orderId, [
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'received_signature' => $signature,
            'expected_signature' => hash('sha512', $orderId.$statusCode.$grossAmount.$keys[0]),
            'server_key_length' => strlen($keys[0]),
            'keys_checked' => count($keys),
        ]);

        throw new InvalidWebhookSignatureException();
    }

    /** Terjemahkan `payment_type` Midtrans ke enum kontrak §6.8. */
    private function mapPaymentMethod(array $payload): string
    {
        return match (strtolower((string) ($payload['payment_type'] ?? ''))) {
            'qris' => Payment::METHOD_QRIS,
            'gopay', 'shopeepay', 'dana', 'ovo' => Payment::METHOD_EWALLET,
            default => Payment::METHOD_VA,
        };
    }
}
