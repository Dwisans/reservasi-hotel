<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembatalan booking. refund_eligible = true hanya bila >= H-3
 * (PRD.md §2.3.5). Refund diproses manual oleh admin.
 */
class Cancellation extends Model
{
    protected $fillable = ['booking_id', 'reason', 'refund_eligible', 'refund_status', 'processed_by'];

    protected function casts(): array
    {
        return ['refund_eligible' => 'boolean'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
