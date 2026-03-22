<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'               => fake()->name(),
            'username'           => fake()->unique()->userName() . fake()->randomNumber(3),
            'email'              => fake()->unique()->safeEmail(),
            'email_verified_at'  => now(),
            'password'           => static::$password ??= Hash::make('password'),
            'role'               => 'client',
            'avatar_url'         => null,
            'cover_url'          => null,
            'bio'                => null,
            'type_of_business'   => null,
            'location'           => null,
            'phone'              => null,
            'website'            => null,
            'availability'       => true,
            'top_rated'          => false,
            'response_time'      => null,
            'avg_pricing'        => null,
            'is_banned'          => false,
            'ban_reason'         => null,
            'ban_expires_at'     => null,
            'username_changed_at'=> null,
            'theme_preference'   => 'light',
            'remember_token'     => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    public function business(): static
    {
        return $this->state(fn () => [
            'role'             => 'business',
            'type_of_business' => fake()->randomElement(['Web Development', 'Design', 'Marketing']),
            'location'         => fake()->city(),
            'availability'     => true,
            'response_time'    => fake()->randomElement(['1 hour', '2 hours', '24 hours']),
            'avg_pricing'      => fake()->randomElement(['$50-100', '$100-200', '$200-500']),
        ]);
    }

    public function banned(): static
    {
        return $this->state(fn () => [
            'is_banned'   => true,
            'ban_reason'  => 'Violation of terms',
            'ban_expires_at' => null,
        ]);
    }
}
