<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class CreateBookingTest extends TestCase
{
    use RefreshDatabase;
    use CreatesBookings;

    private const DAY = '2026-12-10';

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

    private function court(array $venue = [], array $court = []): Court
    {
        $venue = Venue::factory()->create(array_merge([
            'open_time' => '08:00',
            'close_time' => '22:00',
        ], $venue));

        return Court::factory()->create(array_merge([
            'venue_id' => $venue->id,
            'base_price_per_hour' => 150000,
        ], $court));
    }

    private function payload(Court $court, array $overrides = []): array
    {
        return array_merge([
            'court_id' => $court->id,
            'booking_date' => self::DAY,
            'start_time' => '18:00',
            'duration_hours' => 2,
        ], $overrides);
    }

    public function test_customer_can_create_a_booking(): void
    {
        $court = $this->court();
        $customer = User::factory()->create(['phone' => '081234567890']);

        $response = $this->asUser($customer)
            ->postJson('/api/bookings', $this->payload($court, ['notes' => 'Main rutin kantor']))
            ->assertCreated()
            ->assertJsonStructure([
                'booking' => [
                    'id', 'code', 'status', 'source', 'booking_date', 'start_time', 'end_time',
                    'duration_hours', 'total_price', 'customer_name', 'customer_phone',
                    'notes', 'expires_at', 'created_at',
                    'court' => ['id', 'name', 'venue' => ['id', 'name', 'address', 'city']],
                ],
            ])
            ->assertJsonPath('booking.status', Booking::STATUS_PENDING_PAYMENT)
            ->assertJsonPath('booking.total_price', 300000)
            ->assertJsonPath('booking.duration_hours', 2)
            ->assertJsonPath('booking.start_time', '18:00')
            ->assertJsonPath('booking.end_time', '20:00')
            ->assertJsonPath('booking.notes', 'Main rutin kantor');

        $this->assertDatabaseHas('bookings', [
            'id' => $response->json('booking.id'),
            'user_id' => $customer->id,
            'court_id' => $court->id,
        ]);
        $this->assertDatabaseCount('booking_slots', 2);
    }

    public function test_slots_become_booked_in_the_availability_endpoint(): void
    {
        $court = $this->court();
        $customer = User::factory()->create();

        $this->asUser($customer)
            ->postJson('/api/bookings', $this->payload($court))
            ->assertCreated();

        $response = $this->getJson("/api/courts/{$court->id}/availability?date=".self::DAY)->assertOk();
        $statuses = collect($response->json('slots'))->pluck('status', 'start');

        $this->assertSame('booked', $statuses['18:00']);
        $this->assertSame('booked', $statuses['19:00']);
        $this->assertSame('available', $statuses['20:00']);
    }

    public function test_double_booking_returns_conflict(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, self::DAY.' 19:00');

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Sebagian jam yang dipilih sudah dipesan orang lain.');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_booking_a_closed_court_returns_conflict(): void
    {
        $court = $this->court();
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => self::DAY.' 17:00',
            'end_at' => self::DAY.' 19:00',
        ]);

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Lapangan ditutup pada jam yang dipilih.');
    }

    public function test_booking_outside_opening_hours_returns_conflict(): void
    {
        $court = $this->court(['close_time' => '22:00']);

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, [
                'start_time' => '21:00',
                'duration_hours' => 3,
            ]))
            ->assertStatus(409);
    }

    public function test_duration_is_limited_to_four_hours(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, ['duration_hours' => 5]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.duration_hours.0', 'Durasi maksimal 4 jam.');
    }

    public function test_start_time_must_be_a_whole_hour(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, ['start_time' => '18:30']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.start_time.0', 'Jam mulai harus tepat pada jam, contoh 18:00.');
    }

    public function test_past_date_is_rejected(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, ['booking_date' => '2026-11-30']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.booking_date.0', 'Tanggal tidak boleh sebelum hari ini.');
    }

    public function test_past_hour_today_is_rejected(): void
    {
        $court = $this->court();

        // Sekarang 1 Desember 2026 pukul 10:30.
        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, [
                'booking_date' => '2026-12-01',
                'start_time' => '09:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.start_time.0', 'Jam mulai sudah lewat.');
    }

    public function test_later_hour_today_is_allowed(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, [
                'booking_date' => '2026-12-01',
                'start_time' => '14:00',
                'duration_hours' => 1,
            ]))
            ->assertCreated();
    }

    public function test_date_beyond_thirty_days_is_rejected(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, ['booking_date' => '2027-01-15']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.booking_date.0', 'Tanggal paling jauh 30 hari ke depan.');
    }

    public function test_unknown_court_is_rejected(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', $this->payload($court, ['court_id' => 999999]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.court_id.0', 'Lapangan tidak ditemukan.');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['court_id', 'booking_date', 'start_time', 'duration_hours']);
    }

    public function test_owner_cannot_create_a_booking(): void
    {
        $court = $this->court();

        $this->asUser(User::factory()->owner()->create())
            ->postJson('/api/bookings', $this->payload($court))
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_guest_cannot_create_a_booking(): void
    {
        $court = $this->court();

        $this->postJson('/api/bookings', $this->payload($court))->assertUnauthorized();
    }
}