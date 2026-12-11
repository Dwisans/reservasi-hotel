<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\SeasonalPrice;
use App\Models\Voucher;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Satu-satunya tempat menghitung uang (docs/00-PANDUAN.md §4.1 no.6).
 *
 * Prioritas tarif per malam (PRD.md §2.3.3):
 *   high season > weekend (Jumat & Sabtu malam) > weekday (base_price).
 *
 * Urutan kalkulasi total (PRD-Backend.md §3.2):
 *   subtotal kamar → add-on → diskon voucher → pajak & service charge → total → DP 50%.
 */
class PricingService
{
    /**
     * Tarif satu malam untuk tipe kamar pada tanggal tertentu.
     */
    public function calculateNightlyRate(RoomType $roomType, CarbonInterface|string $date): float
    {
        return $this->resolveRate($roomType, $this->normalize($date))[1];
    }

    /**
     * Rincian tarif per tanggal menginap untuk halaman detail & checkout.
     *
     * @return array<int, array{date: string, type: string, price: float}>
     */
    public function getDailyRateBreakdown(
        RoomType $roomType,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut
    ): array {
        $breakdown = [];
        $cursor = $this->normalize($checkIn);
        $end = $this->normalize($checkOut);

        // check-out tidak dihitung sebagai malam menginap (PRD-Backend §3.1).
        while ($cursor->lt($end)) {
            [$type, $price] = $this->resolveRate($roomType, $cursor);

            $breakdown[] = [
                'date' => $cursor->toDateString(),
                'type' => $type,
                'price' => $price,
            ];

            $cursor = $cursor->copy()->addDay();
        }

        return $breakdown;
    }

    /**
     * Total booking lengkap: kamar + add-on − diskon + pajak, lalu DP/sisa.
     *
     * @param  array<int, array{addon: Addon, quantity: int}>  $addonLines
     */
    public function calculateBookingTotal(
        RoomType $roomType,
        CarbonInterface|string $checkIn,
        CarbonInterface|string $checkOut,
        int $rooms = 1,
        array $addonLines = [],
        ?Voucher $voucher = null,
        string $paymentScheme = Booking::SCHEME_FULL,
        int $adults = 1
    ): PriceBreakdown {
        if ($rooms < 1) {
            throw new InvalidArgumentException('Jumlah kamar minimal 1.');
        }

        $nights = $this->getDailyRateBreakdown($roomType, $checkIn, $checkOut);
        $nightCount = count($nights);

        if ($nightCount < 1) {
            throw new InvalidArgumentException('Tanggal menginap minimal 1 malam.');
        }

        // 1–2. Subtotal kamar + add-on.
        $subtotal = round(array_sum(array_column($nights, 'price')) * $rooms, 2);
        $addonTotal = 0.0;
        $normalizedAddons = [];

        foreach ($addonLines as $line) {
            $addon = $line['addon'];
            $quantity = max(1, (int) ($line['quantity'] ?? 1));

            // unit_type menentukan pengali (KONTRAK-DATA §6.7).
            $multiplier = match ($addon->unit_type) {
                Addon::UNIT_PER_NIGHT => $nightCount,
                Addon::UNIT_PER_PERSON => max(1, $adults),
                default => 1,
            };

            $lineTotal = round((float) $addon->price * $quantity * $multiplier, 2);
            $addonTotal += $lineTotal;

            $normalizedAddons[] = [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'quantity' => $quantity,
                'total_price' => $lineTotal,
            ];
        }

        $addonTotal = round($addonTotal, 2);

        // 3. Diskon dihitung dari subtotal kamar + add-on.
        $discount = $voucher ? $this->applyVoucher($voucher, $subtotal + $addonTotal) : 0.0;

        // 4. Pajak & service charge dari nilai setelah diskon (D-02).
        $rate = (float) config('booking.tax_rate') + (float) config('booking.service_charge_rate');
        $tax = round(($subtotal + $addonTotal - $discount) * $rate / 100, 2);

        // 5–6. Total lalu pembagian DP.
        $total = round($subtotal + $addonTotal - $discount + $tax, 2);
        $dp = $paymentScheme === Booking::SCHEME_DP ? round($total / 2, 2) : $total;

        return new PriceBreakdown(
            nights: $nights,
            addonLines: $normalizedAddons,
            rooms: $rooms,
            subtotal: $subtotal,
            addonTotal: $addonTotal,
            discountAmount: $discount,
            taxAmount: $tax,
            totalAmount: $total,
            dpAmount: $dp,
            remainingAmount: round($total - $dp, 2),
        );
    }

    /**
     * Nilai diskon voucher; melempar pesan validasi bila voucher tidak memenuhi syarat.
     */
    public function applyVoucher(Voucher $voucher, float $subtotal): float
    {
        $today = now()->startOfDay();

        if (! $voucher->is_active) {
            throw new InvalidArgumentException('Kode voucher tidak aktif.');
        }

        if ($today->lt($voucher->start_date) || $today->gt($voucher->end_date)) {
            throw new InvalidArgumentException('Kode voucher sudah kadaluarsa.');
        }

        if ($voucher->quota !== null && $voucher->used_count >= $voucher->quota) {
            throw new InvalidArgumentException('Kuota voucher sudah habis.');
        }

        if ($subtotal < (float) $voucher->min_spend) {
            throw new InvalidArgumentException(sprintf(
                'Minimal transaksi untuk voucher ini Rp %s.',
                number_format((float) $voucher->min_spend, 0, ',', '.')
            ));
        }

        $discount = $voucher->type === Voucher::TYPE_PERCENT
            ? $subtotal * (float) $voucher->value / 100
            : (float) $voucher->value;

        // max_discount hanya membatasi voucher persen (KONTRAK-DATA §2.3).
        if ($voucher->max_discount !== null) {
            $discount = min($discount, (float) $voucher->max_discount);
        }

        // Diskon tidak boleh melebihi nilai transaksi.
        return round(min($discount, $subtotal), 2);
    }

    /**
     * @return array{0: string, 1: float} [tipe_tarif, harga]
     */
    private function resolveRate(RoomType $roomType, Carbon $date): array
    {
        // Relasi di-load sekali lalu dipakai ulang untuk semua malam (hindari N+1).
        $season = $roomType->seasonalPrices
            ->sortByDesc('priority')
            ->first(fn (SeasonalPrice $price) => $price->start_date->lte($date)
                && $price->end_date->gte($date));

        if ($season) {
            return ['season', (float) $season->price];
        }

        // Malam Jumat & Sabtu memakai tarif weekend (PRD.md §2.3.3).
        if ($date->isFriday() || $date->isSaturday()) {
            return ['weekend', (float) $roomType->weekend_price];
        }

        return ['weekday', (float) $roomType->base_price];
    }

    private function normalize(CarbonInterface|string $date): Carbon
    {
        return Carbon::parse($date)->startOfDay();
    }
}
