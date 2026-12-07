<?php

namespace App\Services;

/**
 * Hasil perhitungan biaya booking (dipanggil PricingService@calculateBookingTotal).
 *
 * Dipakai controller untuk mengirim `$priceBreakdown` ke Blade (KONTRAK-DATA §5).
 * Semua nominal berasal dari sini — Blade tidak boleh menghitung harga.
 */
final readonly class PriceBreakdown
{
    /**
     * @param  array<int, array{date: string, type: string, price: float}>  $nights
     * @param  array<int, array{addon_id: int, name: string, quantity: int, total_price: float}>  $addonLines
     */
    public function __construct(
        public array $nights,
        public array $addonLines,
        public int $rooms,
        public float $subtotal,
        public float $addonTotal,
        public float $discountAmount,
        public float $taxAmount,
        public float $totalAmount,
        public float $dpAmount,
        public float $remainingAmount,
    ) {}

    /** Bentuk array agar mudah dipakai ulang di view atau response JSON. */
    public function toArray(): array
    {
        return [
            'nights' => $this->nights,
            'addon_lines' => $this->addonLines,
            'rooms' => $this->rooms,
            'subtotal' => $this->subtotal,
            'addon_total' => $this->addonTotal,
            'discount_amount' => $this->discountAmount,
            'tax_amount' => $this->taxAmount,
            'total_amount' => $this->totalAmount,
            'dp_amount' => $this->dpAmount,
            'remaining_amount' => $this->remainingAmount,
        ];
    }
}
