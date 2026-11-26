<?php

namespace Database\Factories;

use App\Models\Court;
use App\Models\CourtPriceRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CourtPriceRule>
 */
class CourtPriceRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'court_id' => Court::factory(),
            'day_type' => CourtPriceRule::DAY_WEEKDAY,
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour' => 200000,
        ];
    }

    public function weekend(): static
    {
        return $this->state(fn () => [
            'day_type' => CourtPriceRule::DAY_WEEKEND,
            'start_time' => '08:00',
            'end_time' => '22:00',
            'price_per_hour' => 250000,
        ]);
    }
}