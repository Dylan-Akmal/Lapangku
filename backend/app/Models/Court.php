<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Court extends Model
{
    use HasFactory;

    protected $fillable = [
        'venue_id',
        'sport_type_id',
        'name',
        'surface',
        'description',
        'base_price_per_hour',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price_per_hour' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Hanya lapangan yang berada di tempat milik pemilik tertentu. */
    public function scopeOwnedBy(Builder $query, User $owner): Builder
    {
        return $query->whereHas(
            'venue',
            fn (Builder $venue) => $venue->where('owner_id', $owner->id)
        );
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function sportType(): BelongsTo
    {
        return $this->belongsTo(SportType::class);
    }

    public function priceRules(): HasMany
    {
        return $this->hasMany(CourtPriceRule::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(CourtClosure::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }
}