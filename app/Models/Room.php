<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Unit kamar fisik. `status` adalah kondisi fisik, bukan status reservasi.
 * Transisi sah: available→occupied/maintenance, occupied→dirty,
 * dirty→cleaning, cleaning→available/maintenance, maintenance→available.
 * Sumber: docs/KONTRAK-DATA.md §6.3.
 */
class Room extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_DIRTY = 'dirty';
    public const STATUS_CLEANING = 'cleaning';
    public const STATUS_MAINTENANCE = 'maintenance';

    protected $fillable = ['room_type_id', 'room_number', 'floor', 'status', 'notes'];

    protected function casts(): array
    {
        return ['floor' => 'integer'];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function bookingDetails(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }
}
