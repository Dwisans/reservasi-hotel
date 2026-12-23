<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\Voucher;
use App\Services\AvailabilityService;
use App\Services\PriceBreakdown;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Estimasi harga untuk form reschedule & pratinjau biaya.
 * Memakai PricingService yang sama dengan BookingService agar angka di layar
 * sama dengan angka yang disimpan (docs/TUGAS.md gate Fase 2).
 *
 * Endpoint ini juga menjadi sumber tunggal pratinjau checkout: add-on, voucher,
 * pajak, dan total dihitung server sehingga harga yang tampil sebelum memesan
 * transparan dan tidak melenceng dari harga final.
 */
class PriceQuoteController extends Controller
{
    public function show(Request $request, PricingService $pricing, AvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'rooms' => ['nullable', 'integer', 'min:1', 'max:5'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'payment_scheme' => ['nullable', 'in:full,dp_50'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $roomType = RoomType::with('seasonalPrices')->findOrFail((int) $data['room_type_id']);
        $rooms = max(1, (int) ($data['rooms'] ?? 1));
        $adults = max(1, (int) ($data['adults'] ?? 1));
        $scheme = $data['payment_scheme'] ?? Booking::SCHEME_FULL;
        $addonLines = $this->addonLines($data['addons'] ?? []);

        [$voucher, $voucherError] = $this->resolveVoucher($data['voucher_code'] ?? null);

        try {
            $breakdown = $this->calculate(
                $pricing, $roomType, $data, $rooms, $adults, $scheme, $addonLines, $voucher
            );
        } catch (InvalidArgumentException $e) {
            // Voucher tidak memenuhi syarat (min. transaksi/kuota/kadaluarsa):
            // tetap kirim angka tanpa voucher agar pratinjau tidak kosong.
            if ($voucher === null) {
                throw $e;
            }

            $voucherError = $e->getMessage();
            $voucher = null;

            $breakdown = $this->calculate(
                $pricing, $roomType, $data, $rooms, $adults, $scheme, $addonLines, null
            );
        }

        return response()->json([
            'room_type_id' => $roomType->id,
            'nights' => count($breakdown->nights),
            'subtotal' => $breakdown->subtotal,
            'addon_total' => $breakdown->addonTotal,
            'discount' => $breakdown->discountAmount,
            'tax' => $breakdown->taxAmount,
            'total' => $breakdown->totalAmount,
            'dp' => $breakdown->dpAmount,
            'remaining' => $breakdown->remainingAmount,
            'voucher' => [
                'code' => $voucher?->code,
                'valid' => $voucher !== null,
                'message' => $voucher !== null
                    ? 'Voucher berhasil diterapkan.'
                    : ($voucherError ?? 'Kode voucher kosong.'),
            ],
            'available' => $availability->checkAvailability(
                $roomType->id,
                $data['check_in_date'],
                $data['check_out_date']
            ),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{addon: Addon, quantity: int}>  $addonLines
     */
    private function calculate(
        PricingService $pricing,
        RoomType $roomType,
        array $data,
        int $rooms,
        int $adults,
        string $scheme,
        array $addonLines,
        ?Voucher $voucher
    ): PriceBreakdown {
        return $pricing->calculateBookingTotal(
            roomType: $roomType,
            checkIn: $data['check_in_date'],
            checkOut: $data['check_out_date'],
            rooms: $rooms,
            addonLines: $addonLines,
            voucher: $voucher,
            paymentScheme: $scheme,
            adults: $adults,
        );
    }

    /**
     * Normalisasi input add-on `[addon_id => quantity]` menjadi baris pricing.
     *
     * @param  array<int|string, mixed>  $selected
     * @return array<int, array{addon: Addon, quantity: int}>
     */
    private function addonLines(array $selected): array
    {
        $quantities = [];

        foreach ($selected as $addonId => $quantity) {
            $quantity = (int) $quantity;

            if ($quantity > 0) {
                $quantities[(int) $addonId] = $quantity;
            }
        }

        if ($quantities === []) {
            return [];
        }

        $addons = Addon::whereIn('id', array_keys($quantities))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach ($quantities as $addonId => $quantity) {
            if ($addons->has($addonId)) {
                $lines[] = ['addon' => $addons->get($addonId), 'quantity' => $quantity];
            }
        }

        return $lines;
    }

    /**
     * @return array{0: ?Voucher, 1: ?string} [voucher, pesan kesalahan]
     */
    private function resolveVoucher(?string $code): array
    {
        if (blank($code)) {
            return [null, null];
        }

        $voucher = Voucher::where('code', strtoupper(trim($code)))->first();

        if ($voucher === null) {
            return [null, 'Kode voucher tidak ditemukan.'];
        }

        return [$voucher, null];
    }
}
