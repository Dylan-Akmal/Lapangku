<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListBookingsTest extends TestCase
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

    private function court(): Court
    {
        $venue = Venue::factory()->create();

        return Court::factory()->create(['venue_id' => $venue->id]);
    }

    public function test_customer_sees_own_bookings_with_court_and_venue(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();

        Booking::factory()->create(['user_id' => $customer->id, 'court_id' => $court->id]);

        $this->asUser($customer)
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id', 'code', 'status', 'booking_date', 'start_time', 'end_time',
                    'duration_hours', 'total_price',
                    'court' => ['id', 'name', 'venue' => ['id', 'name', 'address', 'city']],
                ]],
                'links',
                'meta',
            ]);
    }

    public function test_bookings_of_other_customers_are_hidden(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $court = $this->court();

        $own = Booking::factory()->create(['user_id' => $customer->id, 'court_id' => $court->id]);
        Booking::factory()->create(['user_id' => $other->id, 'court_id' => $court->id]);

        $this->asUser($customer)
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_payment_details_are_not_exposed_in_the_list(): void
    {
        $customer = User::factory()->create();

        Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $this->court()->id,
        ]);

        $this->asUser($customer)
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonMissingPath('data.0.payment_info');
    }

    public function test_list_can_be_filtered_by_status(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();

        $pending = Booking::factory()->create(['user_id' => $customer->id, 'court_id' => $court->id]);
        Booking::factory()->confirmed()->create(['user_id' => $customer->id, 'court_id' => $court->id]);
        Booking::factory()->cancelled()->create(['user_id' => $customer->id, 'court_id' => $court->id]);

        $this->asUser($customer);

        $this->getJson('/api/bookings?status=pending_payment')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);

        $this->getJson('/api/bookings?status=confirmed')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/bookings?status=completed')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_upcoming_filter_hides_past_bookings(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();

        $upcoming = Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
            'booking_date' => '2026-12-10',
        ]);
        Booking::factory()->completed()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
            'booking_date' => '2026-11-20',
        ]);

        $this->asUser($customer);

        $this->getJson('/api/bookings')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/bookings?upcoming=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id);
    }

    public function test_bookings_are_ordered_by_date_descending(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();

        $earlier = Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
        ]);
        $later = Booking::factory()->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
            'booking_date' => '2026-12-20',
        ]);

        $this->asUser($customer)
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonPath('data.0.id', $later->id)
            ->assertJsonPath('data.1.id', $earlier->id);
    }

    public function test_unknown_status_is_rejected(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/bookings?status=lunas')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_invalid_upcoming_value_is_rejected_with_a_readable_message(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/bookings?upcoming=besok')
            ->assertUnprocessable()
            ->assertJsonPath('errors.upcoming.0', 'Nilai upcoming harus true atau false.');
    }

    public function test_list_is_paginated_by_ten(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();

        Booking::factory()->count(12)->create([
            'user_id' => $customer->id,
            'court_id' => $court->id,
        ]);

        $this->asUser($customer);

        $this->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/bookings?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_list_is_empty_for_a_new_customer(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_owner_cannot_list_customer_bookings(): void
    {
        $this->asUser(User::factory()->owner()->create())
            ->getJson('/api/bookings')
            ->assertForbidden();
    }

    public function test_guest_cannot_list_bookings(): void
    {
        $this->getJson('/api/bookings')->assertUnauthorized();
    }
}