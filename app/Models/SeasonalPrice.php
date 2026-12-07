<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Periode tarif high season. Jika dua periode beririsan, `priority`
 * terbesar yang dipakai PricingService.
 * Sumber: docs/KONTRAK-DATA.md §2.3.
 */
class SeasonalPrice extends Model
{
    protected $fillable = ['room_type_id', 'name', 'start_date', 'end_date', 'price', 'priority'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'price' => 'decimal:2',
            'priority' => 'integer',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
