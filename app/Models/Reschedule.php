<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat reschedule; maksimal satu baris per booking (validasi di BookingService). */
class Reschedule extends Model
{
    protected $fillable = [
        'booking_id', 'old_check_in', 'old_check_out', 'new_check_in',
        'new_check_out', 'price_difference', 'requested_by',
    ];

    protected function casts(): array
    {
        return [
            'old_check_in' => 'date',
            'old_check_out' => 'date',
            'new_check_in' => 'date',
            'new_check_out' => 'date',
            'price_difference' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
