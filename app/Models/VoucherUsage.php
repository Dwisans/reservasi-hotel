<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan pemakaian voucher pada satu booking. */
class VoucherUsage extends Model
{
    protected $fillable = ['voucher_id', 'booking_id', 'user_id', 'discount_applied'];

    protected function casts(): array
    {
        return ['discount_applied' => 'decimal:2'];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
