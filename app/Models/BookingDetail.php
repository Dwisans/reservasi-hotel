<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rincian tipe kamar + breakdown tarif per tanggal (JSON).
 * room_id baru terisi saat check-in. Sumber: docs/KONTRAK-DATA.md §2.2 (D-03).
 */
class BookingDetail extends Model
{
    protected $fillable = ['booking_id', 'room_type_id', 'quantity', 'room_id', 'price_per_night'];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'array',
            'quantity' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
