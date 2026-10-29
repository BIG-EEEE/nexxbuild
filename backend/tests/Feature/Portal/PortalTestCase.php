<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Shared role/user helpers for the M8 client-portal test suite — every
 * test class under tests/Feature/Portal needs the same seeded roles and
 * the same handful of "a user with role X" factories.
 */
abstract class PortalTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    protected function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    protected function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    protected function projectManager(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Project Manager');

        return $user;
    }

    protected function developer(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Developer');

        return $user;
    }

    protected function clientUser(?Client $client = null): User
    {
        $client ??= Client::factory()->create();

        $user = User::factory()->forClient($client)->create();
        $user->assignRole('Client');

        return $user;
    }
}
