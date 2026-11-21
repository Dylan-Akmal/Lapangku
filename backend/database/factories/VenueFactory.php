<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Venue>
 */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        $name = 'GOR '.ucwords(fake()->unique()->words(2, true));

        return [
            'owner_id' => User::factory()->owner(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->sentence(),
            'address' => 'Jl. '.fake()->words(2, true).' No. '.fake()->numberBetween(1, 99),
            'city' => fake()->randomElement(['Bandung', 'Jakarta', 'Surabaya', 'Yogyakarta']),
            'latitude' => fake()->latitude(-8, -6),
            'longitude' => fake()->longitude(106, 112),
            'phone' => '022'.fake()->numerify('#######'),
            'open_time' => '08:00',
            'close_time' => '22:00',
            'cancellation_hours' => 24,
            'payment_bank_name' => 'BCA',
            'payment_account_number' => fake()->numerify('##########'),
            'payment_account_holder' => fake()->name(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}