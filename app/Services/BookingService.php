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
            $this->availability->lockAndValidateQuota(
                (int) $data['room_type_id'],
                $data['check_in_date'],
                $data['check_out_date'],
                (int) $data['rooms']
            );

            return $this->persistBooking($data, $userId, Booking::STATUS_PENDING_PAYMENT);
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

            $booking = $this->persistBooking($data, null, Booking::STATUS_CHECKED_IN, $room);

            // Kamar fisik langsung ditempati agar tidak terpilih walk-in lain.
            $room->update(['status' => Room::STATUS_OCCUPIED]);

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
        ?int $requestedBy = null
    ): Booking {
        return DB::transaction(function () use ($booking, $newIn, $newOut, $requestedBy) {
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

            $detail = $booking->details()->with('roomType')->firstOrFail();
            $roomType = $detail->roomType;
            $rooms = max(1, (int) $detail->quantity);

            // 4. Kuota tanggal baru; booking ini dikecualikan agar tidak menghitung dirinya sendiri.
            $this->availability->lockAndValidateQuota($roomType->id, $newIn, $newOut, $rooms, $booking->id);

            $oldIn = $booking->check_in_date->toDateString();
            $oldOut = $booking->check_out_date->toDateString();
            $oldTotal = (float) $booking->total_amount;

            // 5. Tarif baru mengikuti PricingService (bukan hitungan sendiri).
            $nights = $this->pricing->getDailyRateBreakdown($roomType, $newIn, $newOut);
            $newSubtotal = round(array_sum(array_column($nights, 'price')) * $rooms, 2);
            $rate = (float) config('booking.tax_rate') + (float) config('booking.service_charge_rate');
            $newTax = round(($newSubtotal + (float) $booking->addon_total - (float) $booking->discount_amount) * $rate / 100, 2);
            $newTotal = round($newSubtotal + (float) $booking->addon_total - (float) $booking->discount_amount + $newTax, 2);
            $newDp = $booking->payment_scheme === Booking::SCHEME_DP ? round($newTotal / 2, 2) : $newTotal;

            Reschedule::create([
                'booking_id' => $booking->id,
                'old_check_in' => $oldIn,
                'old_check_out' => $oldOut,
                'new_check_in' => $newIn,
                'new_check_out' => $newOut,
                'price_difference' => round($newTotal - $oldTotal, 2),
                'requested_by' => $requestedBy ?? (int) auth()->id(),
            ]);

            $oldStatus = $booking->status;

            $booking->update([
                'check_in_date' => $newIn,
                'check_out_date' => $newOut,
                'total_nights' => count($nights),
                'subtotal' => $newSubtotal,
                'tax_amount' => $newTax,
                'total_amount' => $newTotal,
                'dp_amount' => $newDp,
                'remaining_amount' => round($newTotal - $newDp, 2),
                'reschedule_count' => (int) $booking->reschedule_count + 1,
            ]);

            // Rincian tarif per malam ikut diganti agar invoice tidak menampilkan tanggal lama.
            $detail->update(['price_per_night' => $nights]);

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
     * Pembatalan oleh tamu. Kuota & voucher langsung dilepas; refund
     * diproses manual admin bila memenuhi syarat H-3 (PRD.md §2.3.5).
     */
    public function processCancellation(Booking $booking, string $reason, ?int $requestedBy = null): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $requestedBy) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $cancellable = [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
                Booking::STATUS_CONFIRMED,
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
                'reason' => $reason,
                'refund_eligible' => $eligible,
                // null = tidak berhak/tidak perlu refund; admin mengubah ke done/rejected.
                'refund_status' => $eligible ? 'pending' : null,
            ]);

            $oldStatus = $booking->status;

            $this->releaseVoucher($booking);

            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
                'expires_at' => null,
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

            $detail = $booking->details()->firstOrFail();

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
                $booking->check_out_date
            );

            if (! $free->contains('id', $room->id)) {
                throw new InvalidArgumentException('Kamar sudah dipakai booking lain pada tanggal tersebut.');
            }

            $staffId = $byUserId ?? auth()->id();

            if ($staffId === null) {
                throw new InvalidArgumentException('Check-in harus dicatat oleh staf.');
            }

            $oldStatus = $booking->status;

            $detail->update(['room_id' => $room->id]);

            $booking->update(array_filter([
                'status' => Booking::STATUS_CHECKED_IN,
                'identity_type' => $identity['identity_type'] ?? $booking->identity_type,
                'identity_number' => $identity['identity_number'] ?? $booking->identity_number,
            ], static fn ($value) => $value !== null));

            $room->update(['status' => Room::STATUS_OCCUPIED]);

            $this->logStatus($booking, $oldStatus, Booking::STATUS_CHECKED_IN, $staffId, 'Check-in ke kamar '.$room->room_number);
            $this->logRoomStatus($room, Room::STATUS_AVAILABLE, Room::STATUS_OCCUPIED, $staffId);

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
        ?int $byUserId = null
    ): Booking {
        return DB::transaction(function () use ($booking, $extraCharges, $paymentMethod, $byUserId) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_CHECKED_IN) {
                throw new InvalidArgumentException('Check-out hanya untuk tamu yang sedang menginap.');
            }

            $staffId = $byUserId ?? auth()->id();

            if ($staffId === null) {
                throw new InvalidArgumentException('Check-out harus dicatat oleh staf.');
            }

            $detail = $booking->details()->with('room')->firstOrFail();
            $room = $detail->room;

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

            if ($room !== null) {
                $room->update(['status' => Room::STATUS_DIRTY]);
                $this->logRoomStatus($room, Room::STATUS_OCCUPIED, Room::STATUS_DIRTY, $staffId);
            }

            $this->logStatus(
                $booking,
                $oldStatus,
                Booking::STATUS_CHECKED_OUT,
                $staffId,
                $extraTotal > 0 ? 'Check-out dengan biaya tambahan.' : 'Check-out.'
            );

            return $booking->fresh(['details.room', 'extraCharges', 'payments', 'statusLogs']);
        });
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
     */
    private function persistBooking(        array $data,
        ?int $userId,
        string $status,
        ?Room $room = null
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

        BookingDetail::create([
            'booking_id' => $booking->id,
            'room_type_id' => $roomType->id,
            'quantity' => $rooms,
            'room_id' => $room?->id,
            'price_per_night' => $breakdown->nights,
        ]);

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

    /** Kode unik format BK-YYYYMMDD-XXXX (PRD-Backend.md §2.2). */
    private function generateBookingCode(): string
    {
        do {
            $code = 'BK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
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
