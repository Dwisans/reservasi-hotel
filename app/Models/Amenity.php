<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Fasilitas kamar. Sumber: docs/KONTRAK-DATA.md §2.1. */
class Amenity extends Model
{
    protected $fillable = ['name', 'icon'];

    public function roomTypes(): BelongsToMany
    {
        // Nama pivot eksplisit agar sama dengan migrasi (KONTRAK-DATA §2.1).
        return $this->belongsToMany(RoomType::class, 'room_type_amenity');
    }
}
