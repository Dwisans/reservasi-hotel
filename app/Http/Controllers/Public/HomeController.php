<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Beranda publik. Sumber: docs/KONTRAK-ROUTING.md §2 #1.
 * Variabel view wajib: $featuredRoomTypes, $reviews (docs/KONTRAK-DATA.md §5).
 */
class HomeController extends Controller
{
    public function index(AvailabilityService $availability)
    {
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $featuredRoomTypes = RoomType::query()
            ->with(['amenities', 'images'])
            ->withCount('rooms as total_units')
            ->where('is_active', true)
            ->orderBy('base_price')
            ->take(4)
            ->get();

        $statusesByType = $availability->getRoomsWithAvailabilityStatusByTypes(
            $featuredRoomTypes->pluck('id')->all(),
            $today,
            $tomorrow
        );

        $featuredRoomTypes->each(function (RoomType $roomType) use ($statusesByType) {
            $roomType->available_units = $statusesByType
                ->get($roomType->id, collect())
                ->where('is_selectable', true)
                ->count();
        });

        $reviewAggregate = Review::query()
            ->where('is_published', true)
            ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')
            ->first();
        $reviewTotal = (int) ($reviewAggregate->total ?? 0);
        $reviewAvg = $reviewTotal > 0 ? round((float) ($reviewAggregate->avg_rating ?? 0), 1) : 0.0;

        $totalRoomTypesCount = RoomType::where('is_active', true)->count();
        $totalUnitsCount = Room::whereHas('roomType', fn ($q) => $q->where('is_active', true))->count();

        return view('landing.home', [
            'featuredRoomTypes' => $featuredRoomTypes,
            'totalRoomTypesCount' => $totalRoomTypesCount,
            'totalUnitsCount' => $totalUnitsCount,
            'reviews' => Review::query()
                ->with(['user', 'booking.details.roomType'])
                ->where('is_published', true)
                ->latest()
                ->take(12)
                ->get(),
            'reviewStats' => [
                'total' => $reviewTotal,
                'average' => $reviewAvg,
            ],
        ]);
    }

    /**
     * Simpan ulasan dari pengunjung/tamu di halaman beranda.
     */
    public function storeReview(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'guest_name' => $user ? ['nullable', 'string', 'max:100'] : ['required', 'string', 'min:2', 'max:100'],
            'stay_info' => ['nullable', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'guest_name.required' => 'Nama pengulas wajib diisi.',
            'guest_name.min' => 'Nama pengulas minimal 2 karakter.',
            'rating.required' => 'Silakan pilih rating bintang 1 sampai 5.',
            'comment.required' => 'Komentar ulasan wajib diisi.',
            'comment.min' => 'Komentar ulasan minimal 5 karakter.',
        ]);

        $displayName = trim((string) ($validated['guest_name'] ?? ''));
        if ($displayName === '') {
            $displayName = $user?->name ?? 'Pengunjung The Manuk';
        }

        Review::create([
            'booking_id' => null,
            'user_id' => $user?->id,
            'guest_name' => $displayName,
            'stay_info' => filled($validated['stay_info'] ?? null) ? trim((string) $validated['stay_info']) : 'Pengunjung The Manuk',
            'rating' => (int) $validated['rating'],
            'comment' => trim((string) $validated['comment']),
            'is_published' => true,
        ]);

        return redirect()
            ->to(route('home') . '#ulasan')
            ->with('review_success', 'Terima kasih! Ulasan Anda berhasil ditambahkan.');
    }
}
