<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowBookingTest extends TestCase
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

    private function court(array $venue = []): Court
    {
        $venue = Venue::factory()->create(array_merge([
            'payment_bank_name' => 'BCA',
            'payment_account_number' => '1234567890',
            'payment_account_holder' => 'Pemilik Uji',
        ], $venue));

        return Court::factory()->create(['venue_id' => $venue->id]);
    }

    public function test_customer_can_see_own_booking(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $this->court()->id,
        ]);

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('booking.id', $booking->id)
            ->assertJsonPath('booking.code', $booking->code)
            ->assertJsonStructure([
                'booking' => [
                    'id', 'code', 'status', 'booking_date', 'start_time', 'end_time',
                    'duration_hours', 'total_price', 'customer_name', 'customer_phone',
                    'court' => ['id', 'name', 'venue' => ['id', 'name', 'address', 'city', 'phone', 'cancellation_hours']],
                ],
            ]);
    }

    public function test_pending_booking_includes_payment_info(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $this->court()->id,
            'total_price' => 450000,
        ]);

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonPath('booking.payment_info.bank_name', 'BCA')
            ->assertJsonPath('booking.payment_info.account_number', '1234567890')
            ->assertJsonPath('booking.payment_info.account_holder', 'Pemilik Uji')
            ->assertJsonPath('booking.payment_info.amount', 450000)
            ->assertJsonPath('booking.payment_info.pay_before', $booking->expires_at->format('Y-m-d H:i'));
    }

    public function test_confirmed_booking_hides_payment_info(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->confirmed()->create([
            'user_id' => $customer->id,
            'court_id' => $this->court()->id,
        ]);

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}")
            ->assertOk()
            ->assertJsonMissingPath('booking.payment_info');
    }

    public function test_cancelled_and_expired_bookings_hide_payment_info(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();

        $cancelled = Booking::factory()->cancelled()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
        ]);
        $expired = Booking::factory()->expired()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
        ]);

        $this->asUser($customer);

        $this->getJson("/api/bookings/{$cancelled->id}")
            ->assertOk()
            ->assertJsonMissingPath('booking.payment_info')
            ->assertJsonPath('booking.cancel_reason', 'Berhalangan hadir');

        $this->getJson("/api/bookings/{$expired->id}")
            ->assertOk()
            ->assertJsonMissingPath('booking.payment_info');
    }

    public function test_customer_cannot_see_booking_of_another_customer(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->create([
            'user_id' => User::factory()->create()->id,
            'court_id' => $this->court()->id,
        ]);

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_booking_returns_not_found(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/bookings/999999')
            ->assertNotFound();
    }

    public function test_non_numeric_booking_id_returns_not_found(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/bookings/abc')
            ->assertNotFound();
    }

    public function test_owner_cannot_see_customer_booking(): void
    {
        $booking = Booking::factory()->create(['court_id' => $this->court()->id]);

        $this->asUser(User::factory()->owner()->create())
            ->getJson("/api/bookings/{$booking->id}")
            ->assertForbidden();
    }

    public function test_guest_cannot_see_a_booking(): void
    {
        $booking = Booking::factory()->create(['court_id' => $this->court()->id]);

        $this->getJson("/api/bookings/{$booking->id}")->assertUnauthorized();
    }
}