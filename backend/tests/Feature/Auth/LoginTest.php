<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create(['email' => 'pelanggan@example.com']);

        $this->postJson('/api/login', [
            'email' => 'pelanggan@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'phone', 'role', 'created_at'],
                'token',
            ])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password');
    }

    public function test_token_from_login_can_access_protected_route(): void
    {
        User::factory()->create(['email' => 'pelanggan@example.com']);

        $token = $this->postJson('/api/login', [
            'email' => 'pelanggan@example.com',
            'password' => 'password',
        ])->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'pelanggan@example.com']);

        $this->postJson('/api/login', [
            'email' => 'pelanggan@example.com',
            'password' => 'salah-salah',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_login_fails_with_unknown_email(): void
    {
        $this->postJson('/api/login', [
            'email' => 'tidak-ada@example.com',
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_is_rate_limited_after_ten_attempts(): void
    {
        $payload = ['email' => 'tidak-ada@example.com', 'password' => 'salah-salah'];

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', $payload)->assertUnprocessable();
        }

        $this->postJson('/api/login', $payload)->assertStatus(429);
    }
}