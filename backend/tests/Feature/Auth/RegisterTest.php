<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pelanggan Uji',
            'email' => 'pelanggan@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'customer',
        ], $overrides);
    }

    public function test_customer_can_register(): void
    {
        $this->postJson('/api/register', $this->validPayload())
            ->assertCreated()
            ->assertJsonStructure([
                'user' => ['id', 'name', 'email', 'phone', 'role', 'created_at'],
                'token',
            ])
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('users', [
            'email' => 'pelanggan@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_owner_can_register(): void
    {
        $this->postJson('/api/register', $this->validPayload([
            'email' => 'owner@example.com',
            'role' => 'owner',
        ]))
            ->assertCreated()
            ->assertJsonPath('user.role', 'owner');
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->postJson('/api/register', $this->validPayload())->assertCreated();

        $user = User::where('email', 'pelanggan@example.com')->firstOrFail();

        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_token_from_register_can_access_protected_route(): void
    {
        $token = $this->postJson('/api/register', $this->validPayload())->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'pelanggan@example.com');
    }

    public function test_register_requires_all_required_fields(): void
    {
        $this->postJson('/api/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'role']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'pelanggan@example.com']);

        $this->postJson('/api/register', $this->validPayload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email sudah terdaftar.');
    }

    public function test_role_must_be_customer_or_owner(): void
    {
        $this->postJson('/api/register', $this->validPayload(['role' => 'admin']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->postJson('/api/register', $this->validPayload([
            'password_confirmation' => 'beda-sekali',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $this->postJson('/api/register', $this->validPayload([
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_phone_must_have_valid_format(): void
    {
        $this->postJson('/api/register', $this->validPayload(['phone' => 'abc']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }
}