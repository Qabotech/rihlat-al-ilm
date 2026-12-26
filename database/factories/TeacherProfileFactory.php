<?php

namespace Database\Factories;

use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TeacherProfile> */
class TeacherProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->teacher(),
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addYear(),
        ];
    }

    public function expired(): static
    {
        return $this->state(['subscription_status' => 'expired', 'subscription_expires_at' => now()->subMonth()]);
    }
}
