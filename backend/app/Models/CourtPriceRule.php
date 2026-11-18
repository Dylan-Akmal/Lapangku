<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourtPriceRule extends Model
{
    public const DAY_WEEKDAY = 'weekday';
    public const DAY_WEEKEND = 'weekend';

    protected $fillable = [
        'court_id',
        'day_type',
        'start_time',
        'end_time',
        'price_per_hour',
    ];

    protected function casts(): array
    {
        return [
            'price_per_hour' => 'integer',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }
}