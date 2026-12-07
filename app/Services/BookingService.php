<?php

namespace App\Services;

use App\Exceptions\RoomUnavailableException;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingDetail;
use App\Models\BookingStatusLog;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Voucher;
use App\Models\VoucherUsage;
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

    /**
     * Membuat booking + rincian + add-on + pemakaian voucher dalam satu transaksi.
     */
    private function persistBooking(
        array $data,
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
