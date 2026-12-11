<?php

namespace App\Services;

use App\Exceptions\InvalidWebhookSignatureException;
use App\Jobs\SendBookingVoucherJob;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
     * Unggah bukti transfer manual → booking `waiting_verification`.
     */
    public function submitManualPayment(Booking $booking, UploadedFile $proof, array $meta): Payment
    {
        if ($booking->status !== Booking::STATUS_PENDING_PAYMENT) {
            throw new InvalidArgumentException('Bukti pembayaran hanya dapat diunggah saat menunggu pembayaran.');
        }

        // Path dikembalikan relatif terhadap disk, mis. payment-proofs/abc.jpg.
        $path = $proof->store('payment-proofs', 'local');

        return DB::transaction(function () use ($booking, $path, $meta) {
            $payment = $booking->payments()->create([
                'payment_type' => Payment::TYPE_MANUAL,
                'payment_method' => Payment::METHOD_TRANSFER,
                'amount' => $this->amountDue($booking),
                'proof_file' => $path,
                'status' => Payment::STATUS_PENDING,
                'notes' => sprintf('Transfer dari %s (%s)', $meta['sender_name'], $meta['sender_bank']),
            ]);

            $oldStatus = $booking->status;

            $booking->update([
                'status' => Booking::STATUS_WAITING_VERIFICATION,
                'payment_status' => Booking::PAYMENT_WAITING_VERIFICATION,
            ]);

            $this->bookings->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_WAITING_VERIFICATION,
                $meta['changed_by'] ?? auth()->id(),
                'Bukti pembayaran manual diunggah.'
            );

            return $payment;
        });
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
            $staffId = $byUserId ?? auth()->id();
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

        // Email E-Voucher dikirim lewat queue agar kegagalan email tidak
        // membatalkan perubahan status pembayaran/booking.
        if ($decision === 'approve') {
            SendBookingVoucherJob::dispatch($result->booking_id);
        }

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

        $baseUrl = config('booking.midtrans_is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($baseUrl.'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $booking->booking_code,
                    'gross_amount' => (int) round($this->amountDue($booking)),
                ],
                'customer_details' => [
                    'first_name' => $booking->customer_name,
                    'email' => $booking->customer_email,
                    'phone' => $booking->customer_phone,
                ],
            ]);

        $response->throw();
        $payload = $response->json();

        // Catat niat bayar; transaction_id diisi saat webhook tiba.
        $booking->payments()->create([
            'payment_type' => Payment::TYPE_GATEWAY,
            'payment_method' => Payment::METHOD_VA,
            'amount' => $this->amountDue($booking),
            'status' => Payment::STATUS_PENDING,
            'notes' => 'Menunggu pembayaran gateway.',
        ]);

        return (object) [
            'token' => $payload['token'] ?? null,
            'redirect_url' => $payload['redirect_url'] ?? null,
        ];
    }

    /**
     * Webhook gateway (route #53). Idempoten berdasarkan `transaction_id`.
     *
     * @throws InvalidWebhookSignatureException
     * @throws InvalidArgumentException
     */
    public function handleWebhook(array $payload): void
    {
        $this->verifySignature($payload);

        $transactionId = (string) ($payload['transaction_id'] ?? '');

        // Replay webhook: transaksi yang sama tidak boleh menambah pembayaran.
        if ($transactionId !== '' && Payment::where('transaction_id', $transactionId)->exists()) {
            return;
        }

        $booking = Booking::where('booking_code', (string) ($payload['order_id'] ?? ''))->first();

        if ($booking === null) {
            throw new InvalidArgumentException('Booking tidak ditemukan untuk order_id tersebut.');
        }

        $gatewayStatus = (string) ($payload['transaction_status'] ?? '');

        $paymentStatus = match ($gatewayStatus) {
            'settlement', 'capture' => Payment::STATUS_SUCCESS,
            'pending' => Payment::STATUS_PENDING,
            'deny', 'expire', 'cancel' => Payment::STATUS_FAILED,
            default => throw new InvalidArgumentException('Status transaksi gateway tidak dikenal.'),
        };

        DB::transaction(function () use ($booking, $payload, $transactionId, $paymentStatus, $gatewayStatus) {
            // Pakai record pending yang dibuat createGatewayTransaction bila ada.
            $payment = $booking->payments()
                ->where('payment_type', Payment::TYPE_GATEWAY)
                ->whereNull('transaction_id')
                ->latest()
                ->first();

            $attributes = [
                'transaction_id' => $transactionId !== '' ? $transactionId : null,
                'payment_method' => $this->mapPaymentMethod($payload),
                'amount' => (float) ($payload['gross_amount'] ?? $this->amountDue($booking)),
                'status' => $paymentStatus,
                'notes' => 'Status gateway: '.$gatewayStatus,
            ];

            if ($payment !== null) {
                $payment->update($attributes);
            } else {
                $booking->payments()->create($attributes + [
                    'payment_type' => Payment::TYPE_GATEWAY,
                ]);
            }

            // Hanya settlement/capture yang mengonfirmasi booking.
            if ($paymentStatus === Payment::STATUS_SUCCESS) {
                $oldStatus = $booking->status;

                $booking->update([
                    'status' => Booking::STATUS_CONFIRMED,
                    'payment_status' => $booking->payment_scheme === Booking::SCHEME_DP
                        ? Booking::PAYMENT_DP_PAID
                        : Booking::PAYMENT_PAID,
                ]);

                $this->bookings->logStatus(
                    $booking,
                    $oldStatus,
                    Booking::STATUS_CONFIRMED,
                    null,
                    'Pembayaran gateway berhasil ('.$gatewayStatus.').'
                );
            }
        });

        if ($paymentStatus === Payment::STATUS_SUCCESS) {
            SendBookingVoucherJob::dispatch($booking->id);
        }
    }

    /**
     * Signature Midtrans: sha512(order_id + status_code + gross_amount + server_key).
     */
    private function verifySignature(array $payload): void
    {
        $serverKey = (string) config('booking.midtrans_server_key');

        if ($serverKey === '') {
            throw new InvalidWebhookSignatureException('Gateway belum dikonfigurasi.');
        }

        $expected = hash('sha512', sprintf(
            '%s%s%s%s',
            $payload['order_id'] ?? '',
            $payload['status_code'] ?? '',
            $payload['gross_amount'] ?? '',
            $serverKey
        ));

        if (! hash_equals($expected, (string) ($payload['signature_key'] ?? ''))) {
            throw new InvalidWebhookSignatureException();
        }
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
