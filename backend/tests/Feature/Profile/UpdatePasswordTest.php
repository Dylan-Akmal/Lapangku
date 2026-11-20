<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdatePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', [
                'current_password' => 'password',
                'password' => 'rahasia456',
                'password_confirmation' => 'rahasia456',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Kata sandi berhasil diubah.');

        $this->assertTrue(Hash::check('rahasia456', $user->fresh()->password));
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', [
                'current_password' => 'salah-salah',
                'password' => 'rahasia456',
                'password_confirmation' => 'rahasia456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_current(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', [
                'current_password' => 'password',
                'password' => 'rahasia456',
                'password_confirmation' => 'lain12345',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', [
                'current_password' => 'password',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_other_tokens_are_revoked_but_current_token_stays(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('current');
        $user->createToken('other');

        $this->withToken($current->plainTextToken)
            ->putJson('/api/me/password', [
                'current_password' => 'password',
                'password' => 'rahasia456',
                'password_confirmation' => 'rahasia456',
            ])
            ->assertOk();

        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $current->accessToken->id,
        ]);
    }

    public function test_guest_cannot_change_password(): void
    {
        $this->putJson('/api/me/password', [
            'current_password' => 'password',
            'password' => 'rahasia456',
            'password_confirmation' => 'rahasia456',
        ])->assertUnauthorized();
    }
}