<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Illuminate\Http\Request;

/**
 * Katalog & detail tipe kamar (publik, tanpa login).
 * Sumber: docs/KONTRAK-ROUTING.md §2 #2–#3.
 *
 * Controller hanya memfilter data; harga tetap dihitung PricingService.
 */
class RoomController extends Controller
{
    /**
     * GET /rooms — daftar tipe kamar aktif dengan filter & rincian tarif.
     * Variabel view mengikuti docs/KONTRAK-DATA.md §5.
     */
    public function index(Request $request, AvailabilityService $availability, PricingService $pricing)
    {
        $filters = $request->validate([
            'check_in_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['nullable', 'date_format:Y-m-d', 'after:check_in_date'],
            'rooms' => ['nullable', 'integer', 'min:1'],
            'adults' => ['nullable', 'integer', 'min:1'],
            'children' => ['nullable', 'integer', 'min:0'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'in:price_asc,price_desc,recommended'],
        ]);

        $roomTypes = RoomType::query()
            ->with(['amenities', 'images'])
            ->where('is_active', true)
            ->when($filters['price_min'] ?? null, fn ($query, $min) => $query->where('base_price', '>=', $min))
            ->when($filters['price_max'] ?? null, fn ($query, $max) => $query->where('base_price', '<=', $max))
            ->when($filters['capacity'] ?? null, fn ($query, $cap) => $query->where('capacity', '>=', $cap))
            ->when($filters['amenities'] ?? null, fn ($query, $ids) => $query->whereHas(
                'amenities',
                fn ($amenity) => $amenity->whereIn('amenities.id', $ids)
            ))
            ->when(
                ($filters['sort'] ?? null) === 'price_desc',
                fn ($query) => $query->orderByDesc('base_price'),
                fn ($query) => $query->orderBy('base_price')
            )
            ->paginate(12)
            ->withQueryString();

        // Tanpa tanggal, katalog tetap tampil (harga "mulai dari").
        $hasDates = isset($filters['check_in_date'], $filters['check_out_date']);

        if ($hasDates) {
            $rooms = max(1, (int) ($filters['rooms'] ?? 1));

            $roomTypes->getCollection()->transform(function (RoomType $roomType) use ($filters, $rooms, $availability, $pricing) {
                $roomType->available_units = $availability->checkAvailability(
                    $roomType->id,
                    $filters['check_in_date'],
                    $filters['check_out_date']
                );

                // Rincian per malam dipakai kartu kamar (PRD-Frontend §4.2).
                $roomType->rate_breakdown = $pricing->getDailyRateBreakdown(
                    $roomType,
                    $filters['check_in_date'],
                    $filters['check_out_date']
                );

                $roomType->total_price = array_sum(array_column($roomType->rate_breakdown, 'price')) * $rooms;

                // Nomor & lantai unit fisik yang masih kosong, agar katalog
                // menampilkan data yang sama dengan tape chart.
                $roomType->available_rooms = $availability
                    ->getAvailablePhysicalRooms($roomType->id, $filters['check_in_date'], $filters['check_out_date'])
                    ->take($roomType->available_units)
                    ->map(fn ($room) => [
                        'floor' => (int) $room->floor,
                        'room_number' => $room->room_number,
                    ])
                    ->values()
                    ->all();

                return $roomType;
            });
        }

        return view('landing.rooms.index', [
            'roomTypes' => $roomTypes,
            'filters' => $filters,
            // Daftar fasilitas untuk checkbox panel filter (integrasi Fase 2).
            'amenities' => Amenity::orderBy('name')->get(),
            // shortcut: saran tanggal terdekat belum dihitung, upgrade saat state empty dikerjakan Frontend.
            'nearestAvailable' => collect(),
        ]);
    }

    /**
     * GET /rooms/{roomType:slug} — detail tipe kamar + rincian tarif.
     */
    public function show(Request $request, RoomType $roomType, PricingService $pricing, AvailabilityService $availability)
    {
        abort_unless($roomType->is_active, 404);

        $roomType->load(['amenities', 'images', 'seasonalPrices']);

        $filters = $request->validate([
            'check_in_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out_date' => ['nullable', 'date_format:Y-m-d', 'after:check_in_date'],
            'rooms' => ['nullable', 'integer', 'min:1', 'max:5'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $rooms = max(1, (int) ($filters['rooms'] ?? 1));

        // $rateBreakdown kosong = sidebar booking belum memilih tanggal.
        $hasDates = isset($filters['check_in_date'], $filters['check_out_date']);

        $rateBreakdown = $hasDates
            ? $pricing->getDailyRateBreakdown($roomType, $filters['check_in_date'], $filters['check_out_date'])
            : [];

        // Sisa kuota ditampilkan di panel pemesanan (PRD-Frontend §4.3).
        $availableUnits = $hasDates
            ? $availability->checkAvailability(
                $roomType->id,
                $filters['check_in_date'],
                $filters['check_out_date']
            )
            : null;

        // Unit fisik yang masih kosong (lantai + nomor) agar selaras tape chart.
        $availableRooms = $hasDates
            ? $availability
                ->getAvailablePhysicalRooms($roomType->id, $filters['check_in_date'], $filters['check_out_date'])
                ->take((int) $availableUnits)
                ->map(fn ($room) => [
                    'floor' => (int) $room->floor,
                    'room_number' => $room->room_number,
                ])
                ->values()
                ->all()
            : [];

        return view('landing.rooms.show', [
            'roomType' => $roomType,
            'rateBreakdown' => $rateBreakdown,
            'availableUnits' => $availableUnits,
            'availableRooms' => $availableRooms,
            'rooms' => $rooms,
            'filters' => $filters,
        ]);
    }
}
