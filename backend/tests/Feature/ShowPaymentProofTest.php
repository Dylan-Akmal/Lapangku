<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShowPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /** @return array{0: Payment, 1: User, 2: User} payment, pemesan, pemilik tempat */
    private function paymentWithPeople(): array
    {
        $owner = User::factory()->owner()->create();
        $customer = User::factory()->create();

        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
        ]);

        $path = "proofs/{$booking->id}/bukti.jpg";
        Storage::disk('local')->put($path, 'isi-gambar-palsu');

        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'proof_path' => $path,
        ]);

        return [$payment, $customer, $owner];
    }

    public function test_customer_can_view_own_proof(): void
    {
        [$payment, $customer] = $this->paymentWithPeople();

        $this->asUser($customer)
            ->get("/api/payments/{$payment->id}/proof")
            ->assertOk();
    }

    public function test_venue_owner_can_view_the_proof(): void
    {
        [$payment, , $owner] = $this->paymentWithPeople();

        $this->asUser($owner)
            ->get("/api/payments/{$payment->id}/proof")
            ->assertOk();
    }

    public function test_another_customer_cannot_view_the_proof(): void
    {
        [$payment] = $this->paymentWithPeople();

        $this->asUser(User::factory()->create())
            ->getJson("/api/payments/{$payment->id}/proof")
            ->assertNotFound();
    }

    public function test_another_owner_cannot_view_the_proof(): void
    {
        [$payment] = $this->paymentWithPeople();

        $this->asUser(User::factory()->owner()->create())
            ->getJson("/api/payments/{$payment->id}/proof")
            ->assertNotFound();
    }

    public function test_guest_cannot_view_the_proof(): void
    {
        [$payment] = $this->paymentWithPeople();

        $this->getJson("/api/payments/{$payment->id}/proof")->assertUnauthorized();
    }

    public function test_missing_file_returns_not_found(): void
    {
        [$payment, $customer] = $this->paymentWithPeople();

        Storage::disk('local')->delete($payment->proof_path);

        $this->asUser($customer)
            ->getJson("/api/payments/{$payment->id}/proof")
            ->assertNotFound();
    }

    public function test_payment_without_a_proof_returns_not_found(): void
    {
        [$payment, $customer] = $this->paymentWithPeople();

        $payment->update(['proof_path' => null]);

        $this->asUser($customer)
            ->getJson("/api/payments/{$payment->id}/proof")
            ->assertNotFound();
    }

    public function test_unknown_payment_returns_not_found(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/payments/999999/proof')
            ->assertNotFound();
    }
}