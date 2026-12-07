<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\RoomType;

/**
 * Beranda publik. Sumber: docs/KONTRAK-ROUTING.md §2 #1.
 * Variabel view wajib: $featuredRoomTypes, $reviews (docs/KONTRAK-DATA.md §5).
 */
class HomeController extends Controller
{
    public function index()
    {
        return view('landing.home', [
            'featuredRoomTypes' => RoomType::query()
                ->with(['amenities', 'images'])
                ->where('is_active', true)
                ->orderBy('base_price')
                ->take(3)
                ->get(),
            'reviews' => Review::query()
                ->with('user')
                ->where('is_published', true)
                ->latest()
                ->take(6)
                ->get(),
        ]);
    }
}
