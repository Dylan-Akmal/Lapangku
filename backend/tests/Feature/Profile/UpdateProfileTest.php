<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create(['email' => 'lama@example.com']);

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me', [
                'name' => 'Nama Baru',
                'email' => 'baru@example.com',
                'phone' => '089999999999',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nama Baru')
            ->assertJsonPath('user.email', 'baru@example.com');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'baru@example.com',
            'phone' => '089999999999',
        ]);
    }

    public function test_user_can_keep_own_email(): void
    {
        $user = User::factory()->create(['email' => 'saya@example.com']);

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me', [
                'name' => 'Nama Baru',
                'email' => 'saya@example.com',
                'phone' => '089999999999',
            ])
            ->assertOk();
    }

    public function test_user_cannot_use_email_of_another_user(): void
    {
        User::factory()->create(['email' => 'owner@example.com']);
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me', [
                'name' => 'Nama Baru',
                'email' => 'owner@example.com',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email sudah dipakai pengguna lain.');
    }

    public function test_user_cannot_change_own_role(): void
    {
        $user = User::factory()->create(['email' => 'saya@example.com']);

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me', [
                'name' => 'Nama Baru',
                'email' => 'saya@example.com',
                'role' => 'owner',
            ])
            ->assertOk()
            ->assertJsonPath('user.role', 'customer');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'customer',
        ]);
    }

    public function test_phone_must_have_valid_format(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me', [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'phone' => 'abc',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_name_and_email_are_required(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_guest_cannot_update_profile(): void
    {
        $this->putJson('/api/me', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
        ])->assertUnauthorized();
    }
}