<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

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

        $hasDates = isset($filters['check_in_date'], $filters['check_out_date']);
        $rooms = max(1, (int) ($filters['rooms'] ?? 1));
        $adultPerRoom = isset($filters['adults'])
            ? (int) ceil((int) $filters['adults'] / $rooms)
            : 0;
        $requiredCapacity = max((int) ($filters['capacity'] ?? 0), $adultPerRoom);
        $hasPriceMin = isset($filters['price_min']) && $filters['price_min'] !== '';
        $hasPriceMax = isset($filters['price_max']) && $filters['price_max'] !== '';
        $priceMin = $hasPriceMin ? (float) $filters['price_min'] : null;
        $priceMax = $hasPriceMax ? (float) $filters['price_max'] : null;
        $sort = $filters['sort'] ?? 'recommended';

        $baseQuery = RoomType::query()
            ->with(['amenities', 'images', 'seasonalPrices'])
            ->withCount('rooms as total_units')
            ->where('is_active', true)
            ->when($requiredCapacity > 0, fn ($query) => $query->where('capacity', '>=', $requiredCapacity))
            ->when(! empty($filters['amenities']), function ($query) use ($filters) {
                // Wajib memenuhi SEMUA fasilitas yang dipilih (logika AND).
                foreach ($filters['amenities'] as $amenityId) {
                    $query->whereHas(
                        'amenities',
                        fn ($amenity) => $amenity->where('amenities.id', (int) $amenityId)
                    );
                }
            });

        if (! $hasDates) {
            $today = now()->toDateString();
            $tomorrow = now()->addDay()->toDateString();

            $roomTypes = $baseQuery
                ->when($hasPriceMin, fn ($query) => $query->where('base_price', '>=', $priceMin))
                ->when($hasPriceMax, fn ($query) => $query->where('base_price', '<=', $priceMax))
                ->when(
                    $sort === 'price_desc',
                    fn ($query) => $query->orderByDesc('base_price'),
                    fn ($query) => $query->orderBy('base_price')
                )
                ->paginate(12)
                ->withQueryString();

            $statusesByType = $availability->getRoomsWithAvailabilityStatusByTypes(
                $roomTypes->getCollection()->pluck('id')->all(),
                $today,
                $tomorrow
            );

            $roomTypes->getCollection()->each(function (RoomType $roomType) use ($statusesByType) {
                $roomType->available_units = $statusesByType
                    ->get($roomType->id, collect())
                    ->where('is_selectable', true)
                    ->count();
            });
        } else {
            $perPage = 12;
            $page = max(1, (int) $request->integer('page', 1));

            $matchedTypes = $baseQuery->get();
            $statusesByType = $availability->getRoomsWithAvailabilityStatusByTypes(
                $matchedTypes->pluck('id')->all(),
                $filters['check_in_date'],
                $filters['check_out_date']
            );

            $matched = $matchedTypes->map(function (RoomType $roomType) use ($filters, $rooms, $statusesByType, $pricing) {
                $roomsStatus = $statusesByType->get($roomType->id, collect());
                $selectable = $roomsStatus->where('is_selectable', true)->values();
                $roomType->available_units = $selectable->count();

                // Rincian per malam dipakai kartu kamar (PRD-Frontend §4.2).
                $roomType->rate_breakdown = $pricing->getDailyRateBreakdown(
                    $roomType,
                    $filters['check_in_date'],
                    $filters['check_out_date']
                );

                $nightsCount = max(1, count($roomType->rate_breakdown));
                $singleRoomTotal = array_sum(array_column($roomType->rate_breakdown, 'price'));
                $roomType->total_price = $singleRoomTotal * $rooms;
                $roomType->effective_nightly_price = $singleRoomTotal / $nightsCount;

                // Nomor & lantai unit fisik yang masih kosong, agar katalog
                // menampilkan data yang sama dengan tape chart.
                $roomType->available_rooms = $selectable
                    ->take($roomType->available_units)
                    ->map(fn ($room) => [
                        'floor' => (int) $room['floor'],
                        'room_number' => $room['room_number'],
                    ])
                    ->values()
                    ->all();

                return $roomType;
            })->filter(function (RoomType $roomType) use ($rooms, $hasPriceMin, $priceMin, $hasPriceMax, $priceMax) {
                if ((int) $roomType->available_units < $rooms) {
                    return false;
                }
                if ($hasPriceMin && $roomType->effective_nightly_price < $priceMin) {
                    return false;
                }
                if ($hasPriceMax && $roomType->effective_nightly_price > $priceMax) {
                    return false;
                }

                return true;
            });

            $sorted = $sort === 'price_desc'
                ? $matched->sortByDesc('effective_nightly_price')->values()
                : $matched->sortBy('effective_nightly_price')->values();

            $roomTypes = (new LengthAwarePaginator(
                $sorted->forPage($page, $perPage)->values(),
                $sorted->count(),
                $perPage,
                $page,
                ['path' => $request->url()]
            ))->withQueryString();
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

        $roomsStatus = $hasDates
            ? $availability->getRoomsWithAvailabilityStatus(
                $roomType->id,
                $filters['check_in_date'],
                $filters['check_out_date']
            )
            : collect();

        $availableUnits = $hasDates
            ? min(
                $roomsStatus->where('is_selectable', true)->count(),
                $availability->checkAvailability($roomType->id, $filters['check_in_date'], $filters['check_out_date'])
            )
            : null;

        // Tampilkan seluruh unit kamar pada kategori agar total tetap utuh (mis. n/4),
        // dengan penanda unit yang terpakai / perbaikan agar tidak bisa dipilih.
        $availableRooms = $hasDates
            ? $roomsStatus->values()->all()
            : [];

        $totalUnits = $roomType->rooms()->count();
        $todayAvailableUnits = $availability
            ->getRoomsWithAvailabilityStatus($roomType->id, now()->toDateString(), now()->addDay()->toDateString())
            ->where('is_selectable', true)
            ->count();

        return view('landing.rooms.show', [
            'roomType' => $roomType,
            'rateBreakdown' => $rateBreakdown,
            'availableUnits' => $availableUnits,
            'totalUnits' => $totalUnits,
            'todayAvailableUnits' => $todayAvailableUnits,
            'availableRooms' => $availableRooms,
            'rooms' => $rooms,
            'filters' => $filters,
        ]);
    }
}
