<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Explicit, not left to the DB's own `default(true)` — a
            // freshly `create()`d model's in-memory attribute stays null
            // until the row is re-fetched, which `actingAs()` in tests
            // never does (it pins the exact object it was given).
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * A client-portal user belonging to the given (or a new) Client — does
     * not assign the "Client" role itself since that requires the seeded
     * Spatie roles to exist; call ->assignRole('Client') after create().
     */
    public function forClient(?Client $client = null): static
    {
        return $this->state(fn (array $attributes) => [
            'client_id' => $client?->id ?? Client::factory(),
        ]);
    }
}
