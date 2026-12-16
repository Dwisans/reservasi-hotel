<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tipe kamar. Tarif akhir dihitung PricingService, bukan di model.
 * Relasi: docs/KONTRAK-DATA.md §4.
 */
class RoomType extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'base_price', 'weekend_price',
        'capacity', 'size', 'bed_type', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'weekend_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function amenities(): BelongsToMany
    {
        // Nama pivot eksplisit: Eloquent default-nya amenity_room_type,
        // sedangkan kontrak data memakai room_type_amenity (KONTRAK-DATA §2.1).
        return $this->belongsToMany(Amenity::class, 'room_type_amenity');
    }

    public function images(): HasMany
    {
        return $this->hasMany(RoomTypeImage::class)
            ->orderByDesc('is_primary')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function seasonalPrices(): HasMany
    {
        return $this->hasMany(SeasonalPrice::class);
    }
}
