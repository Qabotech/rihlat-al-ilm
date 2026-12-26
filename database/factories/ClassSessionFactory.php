<?php

namespace Database\Factories;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassSession> */
class ClassSessionFactory extends Factory
{
    protected $model = ClassSession::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'course_id' => Course::factory(),
            'session_number' => 1,
            'held_at' => now()->subDays(3),
            'notes' => null,
        ];
    }
}
