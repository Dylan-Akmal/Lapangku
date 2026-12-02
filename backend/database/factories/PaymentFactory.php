<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'method' => Payment::METHOD_TRANSFER,
            'amount' => 300000,
            'status' => Payment::STATUS_PENDING,
            'proof_path' => 'proofs/1/bukti.jpg',
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'status' => Payment::STATUS_VERIFIED,
            'verified_by' => User::factory()->owner(),
            'verified_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Nominal tidak sesuai.'): static
    {
        return $this->state(fn () => [
            'status' => Payment::STATUS_REJECTED,
            'verified_by' => User::factory()->owner(),
            'verified_at' => now(),
            'reject_reason' => $reason,
        ]);
    }

    public function cash(): static
    {
        return $this->state(fn () => [
            'method' => Payment::METHOD_CASH,
            'proof_path' => null,
        ]);
    }
}