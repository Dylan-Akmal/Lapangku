<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 10:30:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @return array{0: User, 1: Booking, 2: Payment} */
    private function pendingPayment(array $booking = []): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        $booking = Booking::factory()->create(array_merge([
            'court_id' => $court->id,
            'user_id' => User::factory()->create()->id,
        ], $booking));

        $payment = Payment::factory()->create(['booking_id' => $booking->id]);

        return [$owner, $booking, $payment];
    }

    public function test_owner_can_verify_a_payment(): void
    {
        [$owner, $booking, $payment] = $this->pendingPayment();

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/verify")
            ->assertOk()
            ->assertJsonPath('message', 'Pembayaran diverifikasi dan pemesanan dikonfirmasi.')
            ->assertJsonPath('booking.status', Booking::STATUS_CONFIRMED)
            ->assertJsonPath('booking.expires_at', null);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_VERIFIED,
            'verified_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_CONFIRMED,
            'expires_at' => null,
        ]);
        $this->assertNotNull($booking->fresh()->confirmed_at);
    }

    public function test_verified_booking_no_longer_shows_payment_info(): void
    {
        [$owner, $booking, $payment] = $this->pendingPayment();
        $customer = $booking->user;

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/verify")
            ->assertOk();

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('booking.status', Booking::STATUS_CONFIRMED)
            ->assertJsonMissingPath('booking.payment_info');
    }

    public function test_a_payment_cannot_be_verified_twice(): void
    {
        [$owner, , $payment] = $this->pendingPayment();

        $this->asUser($owner);

        $this->postJson("/api/owner/payments/{$payment->id}/verify")->assertOk();
        $this->postJson("/api/owner/payments/{$payment->id}/verify")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pembayaran ini sudah diperiksa sebelumnya.');
    }

    public function test_payment_of_a_cancelled_booking_cannot_be_verified(): void
    {
        [$owner, $booking, $payment] = $this->pendingPayment();
        $booking->update(['status' => Booking::STATUS_CANCELLED]);

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/verify")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pemesanan ini tidak sedang menunggu pembayaran.');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    public function test_owner_can_reject_a_payment_with_a_reason(): void
    {
        [$owner, $booking, $payment] = $this->pendingPayment();

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/reject", [
                'reason' => 'Nominal transfer tidak sesuai.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Pembayaran ditolak. Pelanggan dapat mengunggah bukti baru.')
            ->assertJsonPath('booking.status', Booking::STATUS_PENDING_PAYMENT);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_REJECTED,
            'reject_reason' => 'Nominal transfer tidak sesuai.',
            'verified_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
    }

    public function test_customer_can_upload_again_after_a_rejection(): void
    {
        [$owner, $booking, $payment] = $this->pendingPayment();

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/reject", ['reason' => 'Bukti tidak jelas.'])
            ->assertOk();

        $this->asUser($booking->user)
            ->getJson("/api/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('booking.status', Booking::STATUS_PENDING_PAYMENT)
            ->assertJsonPath('booking.payment_info.amount', $booking->total_price);
    }

    public function test_rejection_requires_a_reason(): void
    {
        [$owner, , $payment] = $this->pendingPayment();

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'Alasan penolakan wajib diisi.');
    }

    public function test_rejection_reason_must_be_long_enough(): void
    {
        [$owner, , $payment] = $this->pendingPayment();

        $this->asUser($owner)
            ->postJson("/api/owner/payments/{$payment->id}/reject", ['reason' => 'no'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_a_payment_cannot_be_rejected_twice(): void
    {
        [$owner, , $payment] = $this->pendingPayment();

        $this->asUser($owner);

        $this->postJson("/api/owner/payments/{$payment->id}/reject", ['reason' => 'Bukti tidak jelas.'])
            ->assertOk();
        $this->postJson("/api/owner/payments/{$payment->id}/reject", ['reason' => 'Bukti tidak jelas.'])
            ->assertStatus(409);
    }

    public function test_another_owner_cannot_review_the_payment(): void
    {
        [, , $payment] = $this->pendingPayment();

        $this->asUser(User::factory()->owner()->create());

        $this->postJson("/api/owner/payments/{$payment->id}/verify")->assertNotFound();
        $this->postJson("/api/owner/payments/{$payment->id}/reject", ['reason' => 'Bukti tidak jelas.'])
            ->assertNotFound();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    public function test_customer_cannot_review_a_payment(): void
    {
        [, $booking, $payment] = $this->pendingPayment();

        $this->asUser($booking->user)
            ->postJson("/api/owner/payments/{$payment->id}/verify")
            ->assertForbidden();
    }

    public function test_guest_cannot_review_a_payment(): void
    {
        [, , $payment] = $this->pendingPayment();

        $this->postJson("/api/owner/payments/{$payment->id}/verify")->assertUnauthorized();
    }

    public function test_unknown_payment_returns_not_found(): void
    {
        [$owner] = $this->pendingPayment();

        $this->asUser($owner)
            ->postJson('/api/owner/payments/999999/verify')
            ->assertNotFound();
    }
}