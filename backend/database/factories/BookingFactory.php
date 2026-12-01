<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $date = now()->addDays(5)->toDateString();

        return [
            'code' => 'LPK-'.strtoupper(Str::random(8)),
            'court_id' => Court::factory(),
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_phone' => '08'.fake()->numerify('##########'),
            'booking_date' => $date,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'duration_hours' => 2,
            'total_price' => 300000,
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'source' => Booking::SOURCE_APP,
            'notes' => null,
            'expires_at' => now()->addMinutes(60),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => Booking::STATUS_CONFIRMED,
            'expires_at' => null,
            'confirmed_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => Booking::STATUS_COMPLETED,
            'expires_at' => null,
            'confirmed_at' => now()->subDays(2),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => Booking::STATUS_CANCELLED,
            'expires_at' => null,
            'cancelled_at' => now(),
            'cancel_reason' => 'Berhalangan hadir',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => Booking::STATUS_EXPIRED,
            'expires_at' => now()->subHour(),
        ]);
    }
}