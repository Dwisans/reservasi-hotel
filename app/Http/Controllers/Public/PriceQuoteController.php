<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Estimasi harga untuk form reschedule & pratinjau biaya.
 * Memakai PricingService yang sama dengan BookingService agar angka di layar
 * sama dengan angka yang disimpan (docs/TUGAS.md gate Fase 2).
 */
class PriceQuoteController extends Controller
{
    public function show(Request $request, PricingService $pricing, AvailabilityService $availability): JsonResponse
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'check_in_date' => ['required', 'date_format:Y-m-d'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after:check_in_date'],
            'rooms' => ['nullable', 'integer', 'min:1', 'max:5'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'payment_scheme' => ['nullable', 'in:full,dp_50'],
        ]);

        $roomType = RoomType::findOrFail((int) $data['room_type_id']);
        $rooms = max(1, (int) ($data['rooms'] ?? 1));

        $breakdown = $pricing->calculateBookingTotal(
            roomType: $roomType,
            checkIn: $data['check_in_date'],
            checkOut: $data['check_out_date'],
            rooms: $rooms,
            paymentScheme: $data['payment_scheme'] ?? Booking::SCHEME_FULL,
            adults: max(1, (int) ($data['adults'] ?? 1)),
        );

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
            'available' => $availability->checkAvailability(
                $roomType->id,
                $data['check_in_date'],
                $data['check_out_date']
            ),
        ]);
    }
}
