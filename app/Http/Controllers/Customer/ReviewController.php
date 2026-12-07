<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Ulasan tamu (route #23). Hanya untuk booking berstatus `checked_out`
 * dan satu booking hanya boleh punya satu ulasan.
 */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, string $code): RedirectResponse
    {
        $booking = Booking::with('review')->where('booking_code', $code)->firstOrFail();

        Gate::authorize('view', $booking);

        if ($booking->status !== Booking::STATUS_CHECKED_OUT) {
            return back()->with('error', 'Ulasan hanya dapat diberikan setelah check-out.');
        }

        // Dijaga juga oleh unique index reviews.booking_id.
        if ($booking->review !== null) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk booking ini.');
        }

        $data = $request->validated();

        $booking->review()->create([
            'user_id' => $request->user()->id,
            'rating' => (int) $data['rating'],
            'comment' => $data['comment'] ?? null,
            // Langsung tampil di beranda (PRD-Frontend §4.1 menampilkan ulasan published).
            'is_published' => true,
        ]);

        return redirect()
            ->route('my.bookings.show', $booking->booking_code)
            ->with('success', 'Terima kasih! Ulasan Anda sudah tersimpan.');
    }
}
