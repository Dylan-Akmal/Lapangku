<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Jalankan request berikutnya sebagai pengguna tertentu (dengan token Sanctum asli).
     */
    protected function asUser(User $user): static
    {
        // Lupakan guard yang tersimpan agar pergantian pengguna benar-benar terbaca.
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }
}