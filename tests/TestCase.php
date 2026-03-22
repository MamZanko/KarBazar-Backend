<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Spatie roles for every test
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('business', 'web');
        Role::findOrCreate('client', 'web');
    }

    /**
     * Create and return an admin user.
     */
    protected function createAdmin(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'role' => 'admin',
        ], $attrs));
        $user->assignRole('admin');
        return $user;
    }

    /**
     * Create and return a business user.
     */
    protected function createBusiness(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'role' => 'business',
        ], $attrs));
        $user->assignRole('business');
        return $user;
    }

    /**
     * Create and return a client user.
     */
    protected function createClient(array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'role' => 'client',
        ], $attrs));
        $user->assignRole('client');
        return $user;
    }
}
