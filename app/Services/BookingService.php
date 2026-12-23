<?php

namespace App\Services;

use App\Exceptions\RoomUnavailableException;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingDetail;
use App\Models\BookingStatusLog;
use App\Models\Cancellation;
use App\Models\ExtraCharge;
use App\Models\Payment;
use App\Models\Reschedule;
use App\Models\Room;
use App\Models\RoomStatusLog;
use App\Models\RoomType;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Logika pembuatan & kedaluwarsa booking (PRD-Backend.md §3.3).
 *
 * Semua penulisan berjalan di dalam DB::transaction dan didahului
 * lock kuota (AvailabilityService@lockAndValidateQuota) agar tidak overbooking.
 * Harga selalu dari PricingService — service ini tidak menghitung tarif sendiri.
 */
class BookingService
{
    public function __construct(
        private PricingService $pricing,
        private AvailabilityService $availability,
    ) {}

    /**
     * Booking online oleh tamu. Status awal selalu pending_payment
     * dan mendapat batas bayar `expires_at` (default 2 jam).
     */
    public function createBooking(array $data, ?int $userId = null): Booking
    {
        return DB::transaction(function () use ($data, $userId) {
            $roomTypeId = (int) $data['room_type_id'];
            $roomsCount = max(1, (int) ($data['rooms'] ?? 1));

            $this->availability->lockAndValidateQuota(
                $roomTypeId,
                $data['check_in_date'],
                $data['check_out_date'],
                $roomsCount
            );

            $selectedRooms = $this->resolveSelectedRooms(
                $data,
                $roomTypeId,
                $data['check_in_date'],
                $data['check_out_date'],
                $roomsCount
            );

            return $this->persistBooking($data, $userId, Booking::STATUS_PENDING_PAYMENT, null, $selectedRooms);
        });
    }

    /**
     * Booking walk-in: user_id null, kamar fisik langsung dialokasikan,
     * status langsung checked_in (PRD-Backend.md §3.3).
     */
    public function createWalkInBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $this->availability->lockAndValidateQuota(
                (int) $data['room_type_id'],
                $data['check_in_date'],
                $data['check_out_date'],
                (int) ($data['rooms'] ?? 1)
            );

            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            if ($room->status !== Room::STATUS_AVAILABLE) {
                throw new RoomUnavailableException('Kamar yang dipilih sedang tidak tersedia.');
            }

            $free = $this->availability->getAvailablePhysicalRooms(
                (int) $data['room_type_id'],
                $data['check_in_date'],
                $data['check_out_date']
            );

            if (! $free->contains('id', $room->id)) {
                throw new RoomUnavailableException("Kamar nomor {$room->room_number} sudah terpesan pada tanggal tersebut.");
            }

            $booking = $this->persistBooking($data, null, Booking::STATUS_CHECKED_IN, $room);

            // Kamar fisik langsung ditempati agar tidak terpilih walk-in lain.
            $room->update(['status' => Room::STATUS_OCCUPIED]);
            if (Auth::id() !== null) {
                $this->logRoomStatus($room, Room::STATUS_AVAILABLE, Room::STATUS_OCCUPIED, (int) Auth::id(), 'Walk-in check-in.');
            }

            return $booking;
        });
    }

    /**
     * Dipanggil scheduler `booking:auto-expire` setiap 5 menit.
     * Melepas kuota (otomatis lewat status) dan mengembalikan kuota voucher.
     *
     * @return int jumlah booking yang kedaluwarsa
     */
    public function expirePendingBookings(): int
    {
        $expired = 0;

        Booking::query()
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->chunkById(100, function ($bookings) use (&$expired) {
                foreach ($bookings as $booking) {
                    DB::transaction(function () use ($booking) {
                        $oldStatus = $booking->status;

                        $this->releaseVoucher($booking);
                        $booking->update(['status' => Booking::STATUS_EXPIRED]);
                        $booking->payments()
                            ->where('status', Payment::STATUS_PENDING)
                            ->update([
                                'status' => Payment::STATUS_FAILED,
                                'notes' => 'Kedaluwarsa karena melewati batas pembayaran.',
                            ]);
                        $this->logStatus(
                            $booking,
                            $oldStatus,
                            Booking::STATUS_EXPIRED,
                            null,
                            'Kedaluwarsa otomatis karena melewati batas pembayaran.'
                        );
                    });

                    $expired++;
                }
            });

        return $expired;
    }

    /**
     * Reschedule booking (maks 1x, paling lambat H-3). Menghitung ulang tarif
     * tanggal baru; `price_difference` boleh negatif bila tanggal baru lebih murah.
     */
    public function processReschedule(
        Booking $booking,
        CarbonInterface|string $newIn,
        CarbonInterface|string $newOut,
        ?int $requestedBy = null,
        ?int $requestedRoomId = null
    ): Booking {
        return DB::transaction(function () use ($booking, $newIn, $newOut, $requestedBy, $requestedRoomId) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            // 1. Hanya booking terkonfirmasi yang boleh dijadwalkan ulang.
            if ($booking->status !== Booking::STATUS_CONFIRMED) {
                throw new InvalidArgumentException('Reschedule hanya dapat dilakukan untuk booking yang sudah terkonfirmasi.');
            }

            // 2. Maksimal satu kali (PRD.md §2.3.5).
            if ((int) $booking->reschedule_count >= 1) {
                throw new InvalidArgumentException('Reschedule hanya dapat dilakukan 1 kali.');
            }

            // 3. Paling lambat H-3 sebelum check-in.
            $minHours = (int) config('booking.reschedule_min_hours', 72);
            $deadline = $booking->check_in_date->copy()->startOfDay()->subHours($minHours);

            if (now()->gt($deadline)) {
                throw new InvalidArgumentException('Reschedule paling lambat H-3 sebelum tanggal check-in.');
            }

            if (! $this->availability->isDateRangeValid($newIn, $newOut)) {
                throw new InvalidArgumentException('Tanggal menginap baru tidak valid.');
            }

            $details = $booking->details()->with('roomType')->get();
            $detail = $details->firstOrFail();
            $roomType = $detail->roomType;
            $rooms = max(1, (int) $details->sum('quantity'));

            // 4. Kuota tanggal baru; booking ini dikecualikan agar tidak menghitung dirinya sendiri.
            $this->availability->lockAndValidateQuota($roomType->id, $newIn, $newOut, $rooms, $booking->id);

            $oldIn = $booking->check_in_date->toDateString();
            $oldOut = $booking->check_out_date->toDateString();
            $oldTotal = (float) $booking->total_amount;
            $alreadyPaid = $this->paidAmount($booking, $oldTotal);

            // 5. Tarif baru mengikuti PricingService (termasuk add-on per malam bila durasi berubah).
            $nights = $this->pricing->getDailyRateBreakdown($roomType, $newIn, $newOut);
            $newNightsCount = count($nights);
            $newSubtotal = round(array_sum(array_column($nights, 'price')) * $rooms, 2);

            $booking->loadMissing('addons.addon');
            $newAddonTotal = (float) $booking->addon_total;
            if ($booking->addons->isNotEmpty()) {
                $newAddonTotal = 0.0;
                foreach ($booking->addons as $bookingAddon) {
                    $addonModel = $bookingAddon->addon;
                    if ($addonModel !== null) {
                        $multiplier = match ($addonModel->unit_type) {
                            Addon::UNIT_PER_NIGHT => $newNightsCount,
                            Addon::UNIT_PER_PERSON => max(1, (int) $booking->adults),
                            default => 1,
                        };
                        $lineTotal = round((float) $bookingAddon->unit_price * (int) $bookingAddon->quantity * $multiplier, 2);
                        if ((float) $bookingAddon->total_price !== $lineTotal) {
                            $bookingAddon->update(['total_price' => $lineTotal]);
                        }
                        $newAddonTotal += $lineTotal;
                    } else {
                        $newAddonTotal += (float) $bookingAddon->total_price;
                    }
                }
                $newAddonTotal = round($newAddonTotal, 2);
            }

            $rate = (float) config('booking.tax_rate') + (float) config('booking.service_charge_rate');
            $newTax = round(max(0, $newSubtotal + $newAddonTotal - (float) $booking->discount_amount) * $rate / 100, 2);
            $newTotal = round(max(0, $newSubtotal + $newAddonTotal - (float) $booking->discount_amount + $newTax), 2);
            $newDp = $booking->payment_scheme === Booking::SCHEME_DP ? round($newTotal / 2, 2) : $newTotal;
            $newRemaining = max(0.0, round($newTotal - $alreadyPaid, 2));
            $newPaymentStatus = $newRemaining <= 0.0
                ? Booking::PAYMENT_PAID
                : ($alreadyPaid > 0.0 ? Booking::PAYMENT_DP_PAID : Booking::PAYMENT_UNPAID);

            Reschedule::create([
                'booking_id' => $booking->id,
                'old_check_in' => $oldIn,
                'old_check_out' => $oldOut,
                'new_check_in' => $newIn,
                'new_check_out' => $newOut,
                'price_difference' => round($newTotal - $oldTotal, 2),
                'requested_by' => $requestedBy ?? (int) Auth::id(),
            ]);

            $oldStatus = $booking->status;

            $booking->update([
                'check_in_date' => $newIn,
                'check_out_date' => $newOut,
                'total_nights' => $newNightsCount,
                'subtotal' => $newSubtotal,
                'addon_total' => $newAddonTotal,
                'tax_amount' => $newTax,
                'total_amount' => $newTotal,
                'dp_amount' => $newDp,
                'remaining_amount' => $newRemaining,
                'payment_status' => $newPaymentStatus,
                'reschedule_count' => (int) $booking->reschedule_count + 1,
            ]);

            $freeRoomIds = $this->availability
                ->getAvailablePhysicalRooms($roomType->id, $newIn, $newOut, $booking->id)
                ->pluck('id')
                ->all();

            // Rincian tarif per malam ikut diganti agar invoice tidak menampilkan tanggal lama.
            // Pastikan unit kamar pada tanggal baru bebas konflik: pakai pilihan tamu bila valid,
            // pertahankan kamar lama bila masih bebas, atau alihkan otomatis ke unit bebas pertama.
            foreach ($details as $bookingDetail) {
                $updates = ['price_per_night' => $nights];

                if ($requestedRoomId !== null) {
                    if (! in_array($requestedRoomId, $freeRoomIds, true)) {
                        throw new RoomUnavailableException('Kamar pilihan sudah dipesan pada tanggal baru. Silakan pilih kamar lain.');
                    }
                    $updates['room_id'] = $requestedRoomId;
                } elseif ($bookingDetail->room_id !== null && ! in_array((int) $bookingDetail->room_id, $freeRoomIds, true)) {
                    $updates['room_id'] = $freeRoomIds[0] ?? null;
                }

                $bookingDetail->update($updates);
            }

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CONFIRMED,
                $requestedBy,
                sprintf('Reschedule dari %s–%s ke %s–%s.', $oldIn, $oldOut, $newIn, $newOut)
            );

            return $booking->fresh(['details', 'reschedules']);
        });
    }

    /**
     * Pengajuan pembatalan oleh tamu: status berubah menjadi `cancellation_requested`,
     * kuota kamar tetap terkunci sampai resepsionis menyetujui atau menolak.
     */
    public function requestCancellation(
        Booking $booking,
        string $reason,
        ?int $requestedBy = null,
        array $refundData = []
    ): Booking {
        return DB::transaction(function () use ($booking, $reason, $requestedBy, $refundData) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $cancellable = [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
                Booking::STATUS_CONFIRMED,
            ];

            if (! in_array($booking->status, $cancellable, true)) {
                throw new InvalidArgumentException('Booking pada status ini tidak dapat diajukan pembatalan.');
            }

            if ($booking->cancellation()->where('status', Cancellation::STATUS_PENDING)->exists()) {
                throw new InvalidArgumentException('Pengajuan pembatalan untuk booking ini sedang menunggu konfirmasi.');
            }

            $minHours = (int) config('booking.reschedule_min_hours', 72);
            $deadline = $booking->check_in_date->copy()->startOfDay()->subHours($minHours);
            $paidAmount = $this->paidAmount($booking);
            $eligible = now()->lte($deadline) && $paidAmount > 0;

            $oldStatus = $booking->status;

            Cancellation::create([
                'booking_id' => $booking->id,
                'request_type' => Cancellation::TYPE_CANCELLATION,
                'previous_status' => $oldStatus,
                'status' => Cancellation::STATUS_PENDING,
                'reason' => $reason,
                'refund_eligible' => $eligible,
                'refund_amount' => $eligible ? $paidAmount : 0,
                'refund_status' => $eligible ? 'pending' : null,
                'refund_bank' => $eligible && filled($refundData['refund_bank'] ?? null) ? trim((string) $refundData['refund_bank']) : null,
                'refund_account_number' => $eligible && filled($refundData['refund_account_number'] ?? null) ? trim((string) $refundData['refund_account_number']) : null,
                'refund_account_name' => $eligible && filled($refundData['refund_account_name'] ?? null) ? trim((string) $refundData['refund_account_name']) : null,
            ]);

            $booking->update([
                'status' => Booking::STATUS_CANCELLATION_REQUESTED,
                'expires_at' => null,
            ]);

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CANCELLATION_REQUESTED,
                $requestedBy,
                'Pengajuan pembatalan oleh tamu: '.$reason
            );

            return $booking->fresh(['cancellation']);
        });
    }

    /**
     * Persetujuan pembatalan oleh resepsionis: melepas kamar & voucher serta menandai cancelled.
     */
    public function approveCancellation(
        Booking $booking,
        int $staffId,
        ?string $staffNote = null,
        bool $markRefundDone = false,
        ?string $refundReference = null
    ): Booking {
        return DB::transaction(function () use ($booking, $staffId, $staffNote, $markRefundDone, $refundReference) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_CANCELLATION_REQUESTED) {
                throw new InvalidArgumentException('Booking tidak sedang menunggu konfirmasi pembatalan.');
            }

            $cancellation = $booking->cancellation()->where('status', Cancellation::STATUS_PENDING)->latest()->first()
                ?? $booking->cancellation()->latest()->first();

            $refundFinalDone = false;

            if ($cancellation !== null) {
                $refundFinalDone = $cancellation->refund_eligible && $markRefundDone;
                $refundAmount = (float) $cancellation->refund_amount > 0
                    ? (float) $cancellation->refund_amount
                    : ($cancellation->refund_eligible ? $this->paidAmount($booking) : 0.0);

                $cancellation->update([
                    'status' => Cancellation::STATUS_APPROVED,
                    'staff_note' => $staffNote ?: null,
                    'refund_amount' => $refundAmount,
                    'refund_status' => $cancellation->refund_eligible
                        ? ($refundFinalDone ? 'done' : 'pending')
                        : null,
                    'refund_reference' => $refundFinalDone && filled($refundReference) ? trim($refundReference) : $cancellation->refund_reference,
                    'refund_completed_at' => $refundFinalDone ? now() : null,
                    'processed_by' => $staffId,
                    'processed_at' => now(),
                ]);
            }

            $oldStatus = $booking->status;

            $this->releaseVoucher($booking);

            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
                'payment_status' => $refundFinalDone ? Booking::PAYMENT_REFUNDED : $booking->payment_status,
                'remaining_amount' => 0,
                'expires_at' => null,
            ]);

            $booking->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_FAILED,
                    'notes' => 'Dibatalkan karena pengajuan pembatalan disetujui resepsionis.',
                ]);

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CANCELLED,
                $staffId,
                'Pembatalan disetujui resepsionis'.($staffNote ? ': '.$staffNote : '.')
            );

            return $booking->fresh(['cancellation']);
        });
    }

    /**
     * Pengajuan pengembalian dana oleh tamu untuk kelebihan bayar reschedule
     * atau pelengkapan rekening pengembalian dana pada pembatalan yang disetujui.
     */
    public function requestRefund(Booking $booking, array $refundData, ?int $requestedBy = null): Cancellation
    {
        return DB::transaction(function () use ($booking, $refundData, $requestedBy) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $bank = trim((string) ($refundData['refund_bank'] ?? ''));
            $accountNumber = trim((string) ($refundData['refund_account_number'] ?? ''));
            $accountName = trim((string) ($refundData['refund_account_name'] ?? ''));

            if ($bank === '' || $accountNumber === '' || $accountName === '') {
                throw new InvalidArgumentException('Data bank/e-wallet, nomor rekening, dan nama pemilik wajib diisi.');
            }

            $existing = $booking->cancellation()->latest()->first();
            $paid = $this->paidAmount($booking);

            // Kasus 1: Booking sudah dibatalkan (lengkapi/perbarui rekening refund selama dana belum dikembalikan).
            if ($booking->status === Booking::STATUS_CANCELLED) {
                if ($paid <= 0.0) {
                    throw new InvalidArgumentException('Tidak terdapat pembayaran pada booking ini untuk dikembalikan.');
                }

                if ($existing !== null && $existing->refund_status === 'done') {
                    throw new InvalidArgumentException('Pengembalian dana untuk pembatalan ini sudah selesai diproses.');
                }

                $refundAmt = ($existing && (float) $existing->refund_amount > 0) ? (float) $existing->refund_amount : $paid;
                $reasonText = trim((string) ($refundData['reason'] ?? ''));

                if ($existing !== null) {
                    $existing->update([
                        'request_type' => Cancellation::TYPE_CANCELLATION,
                        'refund_eligible' => true,
                        'refund_amount' => $refundAmt,
                        'refund_status' => 'pending',
                        'refund_bank' => $bank,
                        'refund_account_number' => $accountNumber,
                        'refund_account_name' => $accountName,
                        'reason' => $reasonText !== '' ? $existing->reason.' — '.$reasonText : $existing->reason,
                    ]);
                    $result = $existing->fresh();
                } else {
                    $result = Cancellation::create([
                        'booking_id' => $booking->id,
                        'request_type' => Cancellation::TYPE_CANCELLATION,
                        'previous_status' => Booking::STATUS_CONFIRMED,
                        'status' => Cancellation::STATUS_APPROVED,
                        'reason' => $reasonText !== '' ? $reasonText : 'Pengajuan pengembalian dana pembatalan.',
                        'refund_eligible' => true,
                        'refund_amount' => $refundAmt,
                        'refund_status' => 'pending',
                        'refund_bank' => $bank,
                        'refund_account_number' => $accountNumber,
                        'refund_account_name' => $accountName,
                        'processed_by' => $requestedBy,
                    ]);
                }

                $this->logStatus(
                    $booking,
                    $booking->status,
                    $booking->status,
                    $requestedBy,
                    sprintf('Pengajuan pengembalian dana Rp %s dikirim ke rekening %s %s.', number_format($refundAmt, 0, ',', '.'), $bank, $accountNumber)
                );

                return $result;
            }

            if ($existing !== null && $existing->request_type === Cancellation::TYPE_CANCELLATION) {
                if (! $existing->refund_eligible || $existing->refund_status === 'done') {
                    throw new InvalidArgumentException('Pengembalian dana untuk pembatalan ini sudah diproses atau tidak memenuhi syarat.');
                }

                $refundAmt = (float) $existing->refund_amount > 0 ? (float) $existing->refund_amount : $paid;
                $existing->update([
                    'refund_amount' => $refundAmt,
                    'refund_bank' => $bank,
                    'refund_account_number' => $accountNumber,
                    'refund_account_name' => $accountName,
                ]);

                return $existing->fresh();
            }

            // Kasus 2: Kelebihan bayar akibat reschedule ke tarif lebih murah.
            $overpaid = max(0.0, round($paid - (float) $booking->total_amount, 2));

            if ($overpaid <= 0.0) {
                throw new InvalidArgumentException('Tidak terdapat kelebihan pembayaran yang dapat diajukan pengembalian dana.');
            }

            if ($existing !== null && $existing->request_type === Cancellation::TYPE_RESCHEDULE_OVERPAYMENT) {
                if ($existing->refund_status === 'done') {
                    throw new InvalidArgumentException('Pengembalian selisih dana sudah selesai diproses.');
                }

                $existing->update([
                    'refund_amount' => $overpaid,
                    'refund_bank' => $bank,
                    'refund_account_number' => $accountNumber,
                    'refund_account_name' => $accountName,
                ]);

                return $existing->fresh();
            }

            $created = Cancellation::create([
                'booking_id' => $booking->id,
                'request_type' => Cancellation::TYPE_RESCHEDULE_OVERPAYMENT,
                'previous_status' => $booking->status,
                'status' => Cancellation::STATUS_APPROVED,
                'reason' => trim((string) ($refundData['reason'] ?? 'Pengembalian selisih biaya setelah ganti jadwal (reschedule).')),
                'refund_eligible' => true,
                'refund_amount' => $overpaid,
                'refund_status' => 'pending',
                'refund_bank' => $bank,
                'refund_account_number' => $accountNumber,
                'refund_account_name' => $accountName,
                'processed_by' => $requestedBy,
            ]);

            $this->logStatus(
                $booking,
                $booking->status,
                $booking->status,
                $requestedBy,
                sprintf('Pengajuan pengembalian selisih dana Rp %s dikirim ke rekening %s %s.', number_format($overpaid, 0, ',', '.'), $bank, $accountNumber)
            );

            return $created;
        });
    }

    /**
     * Penyelesaian transfer pengembalian dana oleh resepsionis / admin.
     */
    public function completeRefund(
        Cancellation $cancellation,
        int $staffId,
        ?string $reference = null,
        ?string $staffNote = null
    ): Cancellation {
        return DB::transaction(function () use ($cancellation, $staffId, $reference, $staffNote) {
            $cancellation = Cancellation::whereKey($cancellation->id)->lockForUpdate()->firstOrFail();

            if (! $cancellation->refund_eligible) {
                throw new InvalidArgumentException('Pengajuan ini tidak memenuhi syarat pengembalian dana.');
            }

            if ($cancellation->status === Cancellation::STATUS_PENDING) {
                throw new InvalidArgumentException('Setujui pembatalan terlebih dahulu sebelum menyelesaikan refund.');
            }

            if ($cancellation->refund_status === 'done') {
                throw new InvalidArgumentException('Pengembalian dana sudah ditandai selesai.');
            }

            $booking = Booking::whereKey($cancellation->booking_id)->lockForUpdate()->firstOrFail();

            $paid = $this->paidAmount($booking);
            $refundAmount = (float) $cancellation->refund_amount > 0
                ? (float) $cancellation->refund_amount
                : ($cancellation->request_type === Cancellation::TYPE_RESCHEDULE_OVERPAYMENT
                    ? max(0.0, round($paid - (float) $booking->total_amount, 2))
                    : $paid);

            $cancellation->update([
                'refund_status' => 'done',
                'refund_amount' => $refundAmount,
                'refund_reference' => filled($reference) ? trim($reference) : null,
                'refund_completed_at' => now(),
                'staff_note' => filled($staffNote) ? trim($staffNote) : $cancellation->staff_note,
                'processed_by' => $staffId,
                'processed_at' => $cancellation->processed_at ?? now(),
            ]);

            if ($cancellation->request_type === Cancellation::TYPE_CANCELLATION || $booking->status === Booking::STATUS_CANCELLED) {
                $booking->update([
                    'payment_status' => Booking::PAYMENT_REFUNDED,
                    'remaining_amount' => 0,
                ]);
            }

            $refText = filled($reference) ? ' (Ref: '.trim($reference).')' : '';
            $this->logStatus(
                $booking,
                $booking->status,
                $booking->status,
                $staffId,
                sprintf('Pengembalian dana sebesar Rp %s selesai ditransfer%s.', number_format($refundAmount, 0, ',', '.'), $refText)
            );

            return $cancellation->fresh(['booking']);
        });
    }

    /**
     * Penolakan pengajuan pembatalan oleh resepsionis: mengembalikan booking ke status sebelumnya.
     */
    public function rejectCancellation(Booking $booking, int $staffId, string $staffNote): Booking
    {
        return DB::transaction(function () use ($booking, $staffId, $staffNote) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_CANCELLATION_REQUESTED) {
                throw new InvalidArgumentException('Booking tidak sedang menunggu konfirmasi pembatalan.');
            }

            $cancellation = $booking->cancellation()->where('status', Cancellation::STATUS_PENDING)->latest()->first()
                ?? $booking->cancellation()->latest()->firstOrFail();

            $restoreStatus = $cancellation->previous_status ?: Booking::STATUS_CONFIRMED;

            $cancellation->update([
                'status' => Cancellation::STATUS_REJECTED,
                'staff_note' => $staffNote,
                'refund_status' => $cancellation->refund_eligible ? 'rejected' : null,
                'processed_by' => $staffId,
                'processed_at' => now(),
            ]);

            $oldStatus = $booking->status;

            $booking->update([
                'status' => $restoreStatus,
                'expires_at' => $restoreStatus === Booking::STATUS_PENDING_PAYMENT
                    ? now()->addHours((int) config('booking.payment_expiry_hours', 2))
                    : null,
            ]);

            $this->logStatus(
                $booking,
                $oldStatus,
                $restoreStatus,
                $staffId,
                'Pengajuan pembatalan ditolak resepsionis: '.$staffNote
            );

            return $booking->fresh(['cancellation']);
        });
    }

    /**
     * Pembatalan langsung (tetap dipertahankan untuk pemanggilan internal/legacy).
     */
    public function processCancellation(Booking $booking, string $reason, ?int $requestedBy = null): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $requestedBy) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $cancellable = [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CANCELLATION_REQUESTED,
            ];

            if (! in_array($booking->status, $cancellable, true)) {
                throw new InvalidArgumentException('Booking pada status ini tidak dapat dibatalkan.');
            }

            // Refund hanya relevan jika sudah ada pembayaran dan masih >= H-3.
            $minHours = (int) config('booking.reschedule_min_hours', 72);
            $deadline = $booking->check_in_date->copy()->startOfDay()->subHours($minHours);
            $eligible = now()->lte($deadline)
                && $booking->payment_status !== Booking::PAYMENT_UNPAID;

            Cancellation::create([
                'booking_id' => $booking->id,
                'previous_status' => $booking->status,
                'status' => Cancellation::STATUS_APPROVED,
                'reason' => $reason,
                'refund_eligible' => $eligible,
                'refund_status' => $eligible ? 'pending' : null,
                'processed_at' => now(),
            ]);

            $oldStatus = $booking->status;

            $this->releaseVoucher($booking);

            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
                'remaining_amount' => 0,
                'expires_at' => null,
            ]);

            $booking->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_FAILED,
                    'notes' => 'Dibatalkan karena reservasi dibatalkan.',
                ]);

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CANCELLED,
                $requestedBy,
                'Pembatalan oleh tamu: '.$reason
            );

            return $booking->fresh(['cancellation']);
        });
    }

    /**
     * Check-in: alokasi kamar fisik, catat identitas, set `checked_in`
     * (PRD-Backend.md §3.3). Hanya booking `confirmed` dan kamar `available`.
     */
    public function checkIn(Booking $booking, Room $room, array $identity = [], ?int $byUserId = null): Booking
    {
        return DB::transaction(function () use ($booking, $room, $identity, $byUserId) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_CONFIRMED) {
                throw new InvalidArgumentException('Check-in hanya untuk booking yang sudah terkonfirmasi.');
            }

            $details = $booking->details()->get();
            $detail = $details->firstOrFail();

            if ((int) $room->room_type_id !== (int) $detail->room_type_id) {
                throw new InvalidArgumentException('Kamar tidak sesuai dengan tipe kamar pesanan.');
            }

            if ($room->status !== Room::STATUS_AVAILABLE) {
                throw new InvalidArgumentException('Kamar harus berstatus available untuk check-in.');
            }

            // Kamar juga harus bebas dari booking aktif lain pada rentang tanggal pesanan.
            $free = $this->availability->getAvailablePhysicalRooms(
                $detail->room_type_id,
                $booking->check_in_date,
                $booking->check_out_date,
                $booking->id
            );

            if (! $free->contains('id', $room->id)) {
                throw new InvalidArgumentException('Kamar sudah dipakai booking lain pada tanggal tersebut.');
            }

            $staffId = $byUserId ?? Auth::id();

            if ($staffId === null) {
                throw new InvalidArgumentException('Check-in harus dicatat oleh staf.');
            }

            $oldStatus = $booking->status;
            $roomsToOccupy = [$room];
            $usedIds = [$room->id];

            $detail->update(['room_id' => $room->id]);

            foreach ($details as $extraDetail) {
                if ($extraDetail->id === $detail->id) {
                    continue;
                }

                $extraRoom = null;
                if ($extraDetail->room_id !== null && ! in_array((int) $extraDetail->room_id, $usedIds, true)) {
                    $candidate = Room::whereKey($extraDetail->room_id)->lockForUpdate()->first();
                    if ($candidate && $candidate->status === Room::STATUS_AVAILABLE && $free->contains('id', $candidate->id)) {
                        $extraRoom = $candidate;
                    }
                }

                if ($extraRoom === null) {
                    $nextFree = $free->first(fn (Room $r) => ! in_array($r->id, $usedIds, true));
                    if ($nextFree === null) {
                        throw new InvalidArgumentException('Unit kamar fisik tambahan yang tersedia tidak mencukupi.');
                    }
                    $extraRoom = Room::whereKey($nextFree->id)->lockForUpdate()->firstOrFail();
                    $extraDetail->update(['room_id' => $extraRoom->id]);
                }

                $roomsToOccupy[] = $extraRoom;
                $usedIds[] = $extraRoom->id;
            }

            $bookingUpdates = array_filter([
                'status' => Booking::STATUS_CHECKED_IN,
                'identity_type' => $identity['identity_type'] ?? $booking->identity_type,
                'identity_number' => $identity['identity_number'] ?? $booking->identity_number,
            ], static fn ($value) => $value !== null);

            $settledNote = '';
            $remaining = (float) $booking->remaining_amount;
            if (! empty($identity['settle_remaining']) && $remaining > 0) {
                $method = in_array($identity['payment_method'] ?? '', [
                    Payment::METHOD_CASH, Payment::METHOD_EDC, Payment::METHOD_TRANSFER,
                ], true) ? (string) $identity['payment_method'] : Payment::METHOD_CASH;

                $booking->payments()->create([
                    'payment_type' => Payment::TYPE_MANUAL,
                    'payment_method' => $method,
                    'amount' => $remaining,
                    'status' => Payment::STATUS_SUCCESS,
                    'verified_by' => $staffId,
                    'verified_at' => now(),
                    'notes' => 'Pelunasan sisa tagihan saat check-in.',
                ]);

                $bookingUpdates['remaining_amount'] = 0;
                $bookingUpdates['payment_status'] = Booking::PAYMENT_PAID;
                $settledNote = ' (Pelunasan Rp '.number_format($remaining, 0, ',', '.').' dicatat)';
            }

            $booking->update($bookingUpdates);

            $occupiedNumbers = [];
            foreach ($roomsToOccupy as $targetRoom) {
                $targetRoom->update(['status' => Room::STATUS_OCCUPIED]);
                $this->logRoomStatus($targetRoom, Room::STATUS_AVAILABLE, Room::STATUS_OCCUPIED, $staffId);
                $occupiedNumbers[] = $targetRoom->room_number;
            }

            $checkInTimeNote = filled($identity['check_in_time'] ?? null)
                ? ' pukul '.trim((string) $identity['check_in_time']).' WIB'
                : '';

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CHECKED_IN,
                $staffId,
                'Check-in'.$checkInTimeNote.' ke kamar '.implode(', ', $occupiedNumbers).$settledNote
            );

            return $booking->fresh(['details.room', 'statusLogs']);
        });
    }

    /**
     * Check-out: catat biaya tambahan, lunasi sisa tagihan, set `checked_out`,
     * dan ubah kamar menjadi `dirty` (PRD-Backend.md §3.3).
     *
     * @param  array<int, array{description: string, amount: numeric}>  $extraCharges
     */
    public function checkOut(
        Booking $booking,
        array $extraCharges = [],
        string $paymentMethod = Payment::METHOD_CASH,
        ?int $byUserId = null,
        ?string $checkOutTime = null
    ): Booking {
        return DB::transaction(function () use ($booking, $extraCharges, $paymentMethod, $byUserId, $checkOutTime) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_CHECKED_IN) {
                throw new InvalidArgumentException('Check-out hanya untuk tamu yang sedang menginap.');
            }

            $staffId = $byUserId ?? Auth::id();

            if ($staffId === null) {
                throw new InvalidArgumentException('Check-out harus dicatat oleh staf.');
            }

            $details = $booking->details()->with('room')->get();

            foreach ($details as $bookingDetail) {
                $occupiedRoom = $bookingDetail->room;
                if ($occupiedRoom !== null) {
                    $occupiedRoom->update(['status' => Room::STATUS_DIRTY]);
                    $this->logRoomStatus($occupiedRoom, Room::STATUS_OCCUPIED, Room::STATUS_DIRTY, $staffId);
                }
            }

            $extraTotal = 0.0;

            foreach ($extraCharges as $line) {
                $amount = (float) ($line['amount'] ?? 0);

                if ($amount <= 0 || blank($line['description'] ?? null)) {
                    continue;
                }

                ExtraCharge::create([
                    'booking_id' => $booking->id,
                    'description' => (string) $line['description'],
                    'amount' => $amount,
                    'added_by' => $staffId,
                ]);

                $extraTotal += $amount;
            }

            // Yang dibayar di meja = sisa tagihan (bila DP) + seluruh biaya tambahan.
            $amountToSettle = round((float) $booking->remaining_amount + $extraTotal, 2);

            if ($amountToSettle > 0) {
                $booking->payments()->create([
                    'payment_type' => Payment::TYPE_MANUAL,
                    'payment_method' => $paymentMethod,
                    'amount' => $amountToSettle,
                    'status' => Payment::STATUS_SUCCESS,
                    'verified_by' => $staffId,
                    'verified_at' => now(),
                    'notes' => 'Pelunasan saat check-out.',
                ]);
            }

            $oldStatus = $booking->status;

            $booking->update([
                'status' => Booking::STATUS_CHECKED_OUT,
                'payment_status' => Booking::PAYMENT_PAID,
                'total_amount' => round((float) $booking->total_amount + $extraTotal, 2),
                'remaining_amount' => 0,
                'expires_at' => null,
            ]);

            $timeNote = filled($checkOutTime) ? ' pukul '.trim((string) $checkOutTime).' WIB' : '';

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CHECKED_OUT,
                $staffId,
                $extraTotal > 0
                    ? 'Check-out'.$timeNote.' dengan biaya tambahan.'
                    : 'Check-out'.$timeNote.'.'
            );

            return $booking->fresh(['details.room', 'extraCharges', 'payments', 'statusLogs']);
        });
    }

    /**
     * Menandai booking confirmed yang tidak hadir (No-Show).
     * Sesuai praktik hotel: kamar fisik TIDAK diubah ke dirty (tetap bersih/available),
     * pembayaran yang sudah masuk hangus (tidak di-refund), dan kuota sisa malam dilepas.
     */
    public function markNoShow(Booking $booking, ?int $staffId = null, ?string $notes = null): Booking
    {
        return DB::transaction(function () use ($booking, $staffId, $notes) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_CONFIRMED) {
                throw new InvalidArgumentException('Hanya booking berstatus terkonfirmasi yang dapat ditandai No-Show.');
            }

            if ($booking->check_in_date->copy()->startOfDay()->gte(now()->startOfDay())) {
                throw new InvalidArgumentException('Booking baru dapat ditandai No-Show setelah melewati tanggal check-in.');
            }

            $oldStatus = $booking->status;

            $booking->update([
                'status' => Booking::STATUS_NO_SHOW,
                'remaining_amount' => 0,
                'expires_at' => null,
            ]);

            $booking->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_FAILED,
                    'notes' => 'Ditutup karena tamu tidak hadir (No-Show).',
                ]);

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_NO_SHOW,
                $staffId,
                $notes ?: 'Tamu tidak hadir (No-Show). Kamar tetap tersedia dan pembayaran yang masuk hangus sesuai kebijakan.'
            );

            return $booking->fresh(['statusLogs']);
        });
    }

    /**
     * Otomatis menutup booking confirmed yang tidak pernah check-in hingga melewati
     * batas waktu check-out (tanggal check-out sudah lewat, atau hari check-out
     * sudah melewati jam check-out standar).
     */
    public function markOverdueNoShows(): int
    {
        $now = now();
        $today = $now->toDateString();
        $standardCheckOut = (string) config('booking.check_out_time', '12:00');
        $passedTodayCheckOut = $now->format('H:i') >= $standardCheckOut;

        $overdue = Booking::query()
            ->where('status', Booking::STATUS_CONFIRMED)
            ->where(function ($query) use ($today, $passedTodayCheckOut) {
                $query->whereDate('check_out_date', '<', $today);

                if ($passedTodayCheckOut) {
                    $query->orWhereDate('check_out_date', '=', $today);
                }
            })
            ->get();

        $count = 0;

        foreach ($overdue as $booking) {
            try {
                $this->markNoShow(
                    $booking,
                    null,
                    'Otomatis ditandai No-Show: tamu tidak melakukan check-in hingga melewati batas waktu check-out ('.$standardCheckOut.' WIB).'
                );
                $count++;
            } catch (InvalidArgumentException) {
                // Lewati bila status berubah di transaksi lain.
            }
        }

        return $count;
    }

    /**
     * Timeline status booking; `changed_by` null berarti sistem.
     */
    public function logStatus(
        Booking $booking,
        ?string $oldStatus,
        string $newStatus,
        ?int $changedBy = null,
        ?string $notes = null
    ): void {
        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy,
            'notes' => $notes,
        ]);
    }

    /** Audit trail perubahan status kamar oleh staf (housekeeping/check-in/out). */
    private function logRoomStatus(Room $room, string $oldStatus, string $newStatus, int $userId, ?string $notes = null): void
    {
        RoomStatusLog::create([
            'room_id' => $room->id,
            'user_id' => $userId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'notes' => $notes,
        ]);
    }

    /**
     * Membuat booking + rincian + add-on + pemakaian voucher dalam satu transaksi.
     *
     * @param  array<int, Room>  $selectedRooms
     */
    private function persistBooking(
        array $data,
        ?int $userId,
        string $status,
        ?Room $room = null,
        array $selectedRooms = []
    ): Booking {
        $roomType = RoomType::with(['seasonalPrices', 'amenities'])->findOrFail((int) $data['room_type_id']);
        $rooms = max(1, (int) ($data['rooms'] ?? 1));
        $adults = max(1, (int) ($data['adults'] ?? 1));
        $addonLines = $this->resolveAddonLines($data['addons'] ?? []);
        $voucher = $this->resolveVoucher($data['voucher_code'] ?? null);

        // Satu-satunya sumber angka: PricingService (docs/00-PANDUAN.md §4.1).
        $breakdown = $this->pricing->calculateBookingTotal(
            roomType: $roomType,
            checkIn: $data['check_in_date'],
            checkOut: $data['check_out_date'],
            rooms: $rooms,
            addonLines: $addonLines,
            voucher: $voucher,
            paymentScheme: $data['payment_scheme'] ?? Booking::SCHEME_FULL,
            adults: $adults,
        );

        $booking = Booking::create([
            'booking_code' => $this->generateBookingCode(),
            'user_id' => $userId,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'customer_phone' => $data['customer_phone'],
            'identity_type' => $data['identity_type'] ?? null,
            'identity_number' => $data['identity_number'] ?? null,
            'check_in_date' => $data['check_in_date'],
            'check_out_date' => $data['check_out_date'],
            'total_nights' => count($breakdown->nights),
            'adults' => $adults,
            'children' => max(0, (int) ($data['children'] ?? 0)),
            'status' => $status,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'payment_scheme' => $data['payment_scheme'] ?? Booking::SCHEME_FULL,
            'subtotal' => $breakdown->subtotal,
            'addon_total' => $breakdown->addonTotal,
            'discount_amount' => $breakdown->discountAmount,
            'tax_amount' => $breakdown->taxAmount,
            'total_amount' => $breakdown->totalAmount,
            'dp_amount' => $breakdown->dpAmount,
            'remaining_amount' => $breakdown->remainingAmount,
            // Walk-in yang langsung check-in tidak punya batas bayar.
            'expires_at' => $status === Booking::STATUS_PENDING_PAYMENT
                ? now()->addHours((int) config('booking.payment_expiry_hours', 2))
                : null,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($selectedRooms !== []) {
            foreach ($selectedRooms as $chosenRoom) {
                BookingDetail::create([
                    'booking_id' => $booking->id,
                    'room_type_id' => $roomType->id,
                    'quantity' => 1,
                    'room_id' => $chosenRoom->id,
                    'price_per_night' => $breakdown->nights,
                ]);
            }
        } else {
            BookingDetail::create([
                'booking_id' => $booking->id,
                'room_type_id' => $roomType->id,
                'quantity' => $rooms,
                'room_id' => $room?->id,
                'price_per_night' => $breakdown->nights,
            ]);
        }

        // Harga satuan disalin saat transaksi agar histori tidak berubah bila master berubah.
        foreach ($breakdown->addonLines as $line) {
            BookingAddon::create([
                'booking_id' => $booking->id,
                'addon_id' => $line['addon_id'],
                'quantity' => $line['quantity'],
                'unit_price' => Addon::findOrFail($line['addon_id'])->price,
                'total_price' => $line['total_price'],
            ]);
        }

        if ($voucher !== null && $breakdown->discountAmount > 0) {
            VoucherUsage::create([
                'voucher_id' => $voucher->id,
                'booking_id' => $booking->id,
                'user_id' => $userId,
                'discount_applied' => $breakdown->discountAmount,
            ]);
            $voucher->increment('used_count');
        }

        $this->logStatus($booking, null, $status, $userId, 'Booking dibuat.');

        return $booking->load(['details', 'addons', 'statusLogs']);
    }

    /**
     * Normalisasi input add-on dari form: [addon_id => quantity].
     * Bentuk list [{addon_id, quantity}] juga diterima agar fleksibel.
     *
     * @return array<int, array{addon: Addon, quantity: int}>
     */
    private function resolveAddonLines(array $selected): array
    {
        $quantities = [];

        foreach ($selected as $key => $value) {
            if (is_array($value)) {
                $addonId = (int) ($value['addon_id'] ?? $key);
                $quantity = (int) ($value['quantity'] ?? 0);
            } else {
                $addonId = (int) $key;
                $quantity = (int) $value;
            }

            if ($quantity > 0) {
                $quantities[$addonId] = ($quantities[$addonId] ?? 0) + $quantity;
            }
        }

        if ($quantities === []) {
            return [];
        }

        // Hanya add-on aktif yang boleh dipakai.
        $addons = Addon::whereIn('id', array_keys($quantities))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($quantities as $addonId => $quantity) {
            $addon = $addons->get($addonId);

            if ($addon === null) {
                throw new InvalidArgumentException('Add-on tidak tersedia atau sudah nonaktif.');
            }

            $lines[] = ['addon' => $addon, 'quantity' => $quantity];
        }

        return $lines;
    }

    private function resolveVoucher(?string $code): ?Voucher
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return null;
        }

        $voucher = Voucher::where('code', $code)->first();

        if ($voucher === null) {
            throw new InvalidArgumentException('Kode voucher tidak ditemukan.');
        }

        return $voucher;
    }

    /**
     * Validasi dan kunci kamar fisik bila tamu memilih nomor kamar tertentu.
     *
     * @return array<int, Room>
     */
    private function resolveSelectedRooms(
        array $data,
        int $roomTypeId,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        int $roomsCount
    ): array {
        $ids = [];

        if (! empty($data['room_ids']) && is_array($data['room_ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $data['room_ids']))));
        } elseif (! empty($data['room_id'])) {
            $ids = [(int) $data['room_id']];
        }

        if ($ids === []) {
            return [];
        }

        if (count($ids) !== $roomsCount) {
            throw new InvalidArgumentException("Pilih tepat {$roomsCount} nomor kamar sesuai jumlah kamar pesanan.");
        }

        $lockedRooms = Room::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

        if ($lockedRooms->count() !== count($ids)) {
            throw new InvalidArgumentException('Nomor kamar yang dipilih tidak valid.');
        }

        $freeRoomIds = $this->availability
            ->getAvailablePhysicalRooms($roomTypeId, $checkIn, $checkOut)
            ->pluck('id')
            ->all();

        $ordered = [];
        foreach ($ids as $id) {
            $chosen = $lockedRooms->get($id);
            if ($chosen === null || (int) $chosen->room_type_id !== $roomTypeId) {
                throw new InvalidArgumentException('Kamar yang dipilih tidak sesuai dengan kategori kamar.');
            }
            if ($chosen->status === Room::STATUS_MAINTENANCE || ! in_array($id, $freeRoomIds, true)) {
                throw new RoomUnavailableException("Kamar nomor {$chosen->room_number} sudah tidak tersedia untuk tanggal tersebut.");
            }
            $ordered[] = $chosen;
        }

        return $ordered;
    }

    /** Kode unik format BK-YYYYMMDD-XXXX (PRD-Backend.md §2.2). */
    private function generateBookingCode(): string
    {
        do {
            $code = 'BK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }

    /** Total dana yang benar-benar sudah dibayar sukses oleh tamu. */
    public function paidAmount(Booking $booking, ?float $fallbackTotal = null): float
    {
        $paid = round((float) $booking->payments()
            ->where('status', Payment::STATUS_SUCCESS)
            ->sum('amount'), 2);

        if ($paid > 0.0) {
            return $paid;
        }

        // Fallback untuk data/fixture terkonfirmasi tanpa baris tabel payments.
        if ($booking->payment_status === Booking::PAYMENT_PAID || $booking->payment_status === Booking::PAYMENT_REFUNDED) {
            return round((float) ($fallbackTotal ?? $booking->total_amount), 2);
        }

        if ($booking->payment_status === Booking::PAYMENT_DP_PAID) {
            return round((float) $booking->dp_amount, 2);
        }

        return 0.0;
    }

    /** Mengembalikan kuota voucher saat booking kedaluwarsa/batal. */
    private function releaseVoucher(Booking $booking): void
    {
        $usages = VoucherUsage::where('booking_id', $booking->id)->get();

        foreach ($usages as $usage) {
            $voucher = $usage->voucher;

            if ($voucher !== null && $voucher->used_count > 0) {
                $voucher->decrement('used_count');
            }

            $usage->delete();
        }
    }
}
