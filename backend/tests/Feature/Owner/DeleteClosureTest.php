<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteClosureTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_own_closure(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $closure = CourtClosure::factory()->create(['court_id' => $court->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/closures/{$closure->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Penutupan berhasil dihapus.');

        $this->assertDatabaseMissing('court_closures', ['id' => $closure->id]);
        $this->assertDatabaseHas('courts', ['id' => $court->id]);
    }

    public function test_closures_are_removed_when_their_court_is_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $closure = CourtClosure::factory()->create(['court_id' => $court->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/courts/{$court->id}")
            ->assertOk();

        $this->assertDatabaseMissing('court_closures', ['id' => $closure->id]);
    }

    public function test_owner_cannot_delete_closure_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $closureOfOther = CourtClosure::factory()->create();

        $this->asUser($owner)
            ->deleteJson("/api/owner/closures/{$closureOfOther->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('court_closures', ['id' => $closureOfOther->id]);
    }

    public function test_unknown_closure_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->deleteJson('/api/owner/closures/999999')
            ->assertNotFound();
    }

    public function test_customer_cannot_delete_closure(): void
    {
        $customer = User::factory()->create();
        $closure = CourtClosure::factory()->create();

        $this->asUser($customer)
            ->deleteJson("/api/owner/closures/{$closure->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('court_closures', ['id' => $closure->id]);
    }

    public function test_guest_cannot_delete_closure(): void
    {
        $closure = CourtClosure::factory()->create();

        $this->deleteJson("/api/owner/closures/{$closure->id}")->assertUnauthorized();
    }
}