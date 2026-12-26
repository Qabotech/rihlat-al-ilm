<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'teacher_id' => User::factory()->teacher(),
            'course_id' => null,
            'child_name' => fake()->firstName(),
            'child_dob' => fake()->dateTimeBetween('-12 years', '-5 years')->format('Y-m-d'),
            'current_level' => 1,
        ];
    }
}
