<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Reservasi. Status disimpan sebagai string + konstanta (bukan enum DB)
 * agar penambahan nilai tidak butuh migrasi. Sumber: docs/KONTRAK-DATA.md §6.1, §6.2.
 */
class Booking extends Model
{
    // Status booking: 9 nilai (§6.1 + cancellation_requested + no_show).
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_WAITING_VERIFICATION = 'waiting_verification';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_CANCELLATION_REQUESTED = 'cancellation_requested';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_NO_SHOW = 'no_show';

    // Status pembayaran: 6 nilai, termasuk waiting_verification (D-01, §6.2).
    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_DP_PAID = 'dp_paid';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_WAITING_VERIFICATION = 'waiting_verification';
    public const PAYMENT_REFUNDED = 'refunded';
    public const PAYMENT_REJECTED = 'rejected';

    // Skema bayar (§6.5).
    public const SCHEME_FULL = 'full';
    public const SCHEME_DP = 'dp_50';

    protected $fillable = [
        'booking_code', 'user_id', 'customer_name', 'customer_email', 'customer_phone',
        'identity_type', 'identity_number', 'check_in_date', 'check_out_date',
        'total_nights', 'adults', 'children', 'status', 'payment_status',
        'payment_scheme', 'subtotal', 'addon_total', 'discount_amount', 'tax_amount',
        'total_amount', 'dp_amount', 'remaining_amount', 'reschedule_count',
        'expires_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'expires_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'addon_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'total_nights' => 'integer',
            'adults' => 'integer',
            'children' => 'integer',
            'reschedule_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(BookingStatusLog::class);
    }

    public function extraCharges(): HasMany
    {
        return $this->hasMany(ExtraCharge::class);
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(Reschedule::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(Cancellation::class);
    }
}
