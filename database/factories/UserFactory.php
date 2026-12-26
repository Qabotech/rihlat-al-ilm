<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_STUDENT,
            'phone' => fake()->numerify('+9665########'),
            'locale' => 'ar',
            'remember_token' => Str::random(10),
        ];
    }

    public function teacher(): static
    {
        return $this->state(['role' => User::ROLE_TEACHER, 'locale' => 'en']);
    }

    public function admin(): static
    {
        return $this->state(['role' => User::ROLE_ADMIN, 'locale' => 'en']);
    }

    public function english(): static
    {
        return $this->state(['locale' => 'en']);
    }
}
