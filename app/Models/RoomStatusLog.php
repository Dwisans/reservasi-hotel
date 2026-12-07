<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit trail perubahan status kamar oleh housekeeping. */
class RoomStatusLog extends Model
{
    protected $fillable = ['room_id', 'user_id', 'old_status', 'new_status', 'notes'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
