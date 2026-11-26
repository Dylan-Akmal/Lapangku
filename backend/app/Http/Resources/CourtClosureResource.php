<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\CourtClosure */
class CourtClosureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'court_id' => $this->court_id,
            'start_at' => $this->start_at->format('Y-m-d H:i'),
            'end_at' => $this->end_at->format('Y-m-d H:i'),
            'reason' => $this->reason,
        ];
    }
}