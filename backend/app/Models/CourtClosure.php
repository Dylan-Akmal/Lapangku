<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtClosure extends Model
{
    use HasFactory;

    protected $fillable = ['court_id', 'start_at', 'end_at', 'reason'];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    /** Hanya penutupan pada lapangan milik pemilik tertentu. */
    public function scopeOwnedBy(Builder $query, User $owner): Builder
    {
        return $query->whereHas(
            'court',
            fn (Builder $court) => $court->ownedBy($owner)
        );
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}