<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class Payment extends Model
{
    use HasFactory;
    public const METHOD_TRANSFER = 'transfer';
    public const METHOD_CASH = 'cash';

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'booking_id',
        'method',
        'amount',
        'status',
        'proof_path',
        'verified_by',
        'verified_at',
        'reject_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

        /** Hanya pembayaran pada pemesanan di lapangan milik pemilik tertentu. */
    public function scopeOwnedBy(Builder $query, User $owner): Builder
    {
        return $query->whereHas(
            'booking',
            fn (Builder $booking) => $booking->ownedBy($owner)
        );
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}