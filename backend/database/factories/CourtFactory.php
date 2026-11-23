<?php

namespace Database\Factories;

use App\Models\SportType;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Court>
 */
class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'sport_type_id' => SportType::factory(),
            'name' => 'Lapangan '.strtoupper(fake()->unique()->lexify('???')),
            'surface' => fake()->randomElement(['Rumput sintetis', 'Vinyl', 'Parket', 'Semen']),
            'description' => fake()->sentence(),
            'base_price_per_hour' => fake()->randomElement([100000, 150000, 200000]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}