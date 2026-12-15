<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran (gateway atau manual). `transaction_id` unik agar webhook
 * idempoten. Sumber: docs/KONTRAK-DATA.md §2.2, §6.4, §6.8, §6.9.
 */
class Payment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REJECTED = 'rejected';

    public const TYPE_GATEWAY = 'gateway';
    public const TYPE_MANUAL = 'manual';

    public const METHOD_VA = 'va';
    public const METHOD_QRIS = 'qris';
    public const METHOD_EWALLET = 'ewallet';
    public const METHOD_TRANSFER = 'transfer';
    public const METHOD_CASH = 'cash';
    public const METHOD_EDC = 'edc';

    protected $fillable = [
        'booking_id', 'transaction_id', 'payment_type', 'payment_method',
        'amount', 'proof_file', 'status', 'verified_by', 'verified_at', 'notes',
        'snap_token', 'snap_order_id', 'snap_redirect_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Staf yang memverifikasi pembayaran manual. */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
