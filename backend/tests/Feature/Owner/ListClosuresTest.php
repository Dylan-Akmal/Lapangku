<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListClosuresTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $court];
    }

    public function test_owner_sees_upcoming_closures_ordered_by_start_time(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $later = now()->addDays(12)->setTime(8, 0);
        $sooner = now()->addDays(10)->setTime(8, 0);

        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => $later,
            'end_at' => $later->copy()->addHours(2),
        ]);
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => $sooner,
            'end_at' => $sooner->copy()->addHours(4),
        ]);

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$court->id}/closures")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.start_at', $sooner->format('Y-m-d H:i'))
            ->assertJsonPath('data.1.start_at', $later->format('Y-m-d H:i'))
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'court_id', 'start_at', 'end_at', 'reason']],
            ]);
    }

    public function test_past_closures_are_hidden_unless_requested(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $past = now()->subDays(5)->setTime(8, 0);
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => $past,
            'end_at' => $past->copy()->addHours(4),
        ]);

        $this->asUser($owner);

        $this->getJson("/api/owner/courts/{$court->id}/closures")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/owner/courts/{$court->id}/closures?include_past=true")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_ongoing_closure_is_still_listed(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => now()->subHours(2)->startOfHour(),
            'end_at' => now()->addHours(2)->startOfHour(),
        ]);

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$court->id}/closures")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_list_only_contains_closures_of_the_requested_court(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create(['venue_id' => $court->venue_id]);

        CourtClosure::factory()->create(['court_id' => $court->id]);
        CourtClosure::factory()->create(['court_id' => $otherCourt->id]);

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$court->id}/closures")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_owner_cannot_list_closures_of_another_owners_court(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$courtOfOther->id}/closures")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_court_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/courts/999999/closures')
            ->assertNotFound();
    }

    public function test_customer_cannot_list_closures(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->getJson("/api/owner/courts/{$court->id}/closures")
            ->assertForbidden();
    }

    public function test_guest_cannot_list_closures(): void
    {
        $court = Court::factory()->create();

        $this->getJson("/api/owner/courts/{$court->id}/closures")->assertUnauthorized();
    }
}