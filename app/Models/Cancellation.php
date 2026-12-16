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
    public const TYPE_CANCELLATION = 'cancellation';
    public const TYPE_RESCHEDULE_OVERPAYMENT = 'reschedule_overpayment';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'booking_id',
        'request_type',
        'previous_status',
        'status',
        'reason',
        'staff_note',
        'refund_eligible',
        'refund_amount',
        'refund_status',
        'refund_bank',
        'refund_account_number',
        'refund_account_name',
        'refund_reference',
        'refund_completed_at',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'refund_eligible' => 'boolean',
            'refund_amount' => 'decimal:2',
            'refund_completed_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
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
