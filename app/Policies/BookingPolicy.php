<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Otorisasi booking (PRD-Backend.md §4).
 * Tamu hanya boleh melihat booking miliknya; staf boleh melihat semua.
 * Walk-in (`user_id` null) hanya bisa diakses staf.
 */
class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_RECEPTIONIST, User::ROLE_HOUSEKEEPING], true)) {
            return true;
        }

        return $booking->user_id !== null && (int) $booking->user_id === (int) $user->id;
    }

    public function update(User $user, Booking $booking): bool
    {
        // Tamu boleh mengubah booking miliknya selama belum check-out.
        if ((int) $booking->user_id === (int) $user->id) {
            return in_array($booking->status, [
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_WAITING_VERIFICATION,
                Booking::STATUS_CONFIRMED,
            ], true);
        }

        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_RECEPTIONIST], true);
    }
}
