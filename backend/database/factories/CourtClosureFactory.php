<?php

namespace Database\Factories;

use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CourtClosure>
 */
class CourtClosureFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(10)->setTime(8, 0);

        return [
            'court_id' => Court::factory(),
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(4),
            'reason' => 'Perawatan lantai',
        ];
    }
}