<?php

namespace Tests\Feature;

use App\Models\SportType;
use Database\Seeders\SportTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SportTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_sport_types_are_public_and_sorted_by_name(): void
    {
        SportType::factory()->create(['name' => 'Voli', 'slug' => 'voli']);
        SportType::factory()->create(['name' => 'Basket', 'slug' => 'basket']);
        SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);

        $this->getJson('/api/sport-types')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Basket')
            ->assertJsonPath('data.1.name', 'Futsal')
            ->assertJsonPath('data.2.name', 'Voli')
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'slug']]]);
    }

    public function test_sport_types_list_is_empty_when_nothing_exists(): void
    {
        $this->getJson('/api/sport-types')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_seeder_creates_the_six_default_sport_types(): void
    {
        $this->seed(SportTypeSeeder::class);

        $this->assertDatabaseCount('sport_types', 6);
        $this->assertDatabaseHas('sport_types', ['slug' => 'futsal', 'name' => 'Futsal']);
        $this->assertDatabaseHas('sport_types', ['slug' => 'mini-soccer', 'name' => 'Mini Soccer']);
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(SportTypeSeeder::class);
        $this->seed(SportTypeSeeder::class);

        $this->assertDatabaseCount('sport_types', 6);
    }
}