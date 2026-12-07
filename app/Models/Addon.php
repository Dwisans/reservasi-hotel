<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Layanan tambahan. `unit_type` menentukan pengali di PricingService:
 * per_night × jumlah malam, per_person × jumlah tamu, fixed × 1.
 * Sumber: docs/KONTRAK-DATA.md §6.7.
 */
class Addon extends Model
{
    public const UNIT_PER_NIGHT = 'per_night';
    public const UNIT_PER_PERSON = 'per_person';
    public const UNIT_FIXED = 'fixed';

    protected $fillable = ['name', 'price', 'unit_type', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function bookingAddons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }
}
