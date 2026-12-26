<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return ['student_id' => Student::factory(), 'status' => 'pending', 'amount' => 0];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active', 'start_at' => now()->subMonth(), 'end_at' => now()->addMonths(2), 'amount' => 300]);
    }
}
