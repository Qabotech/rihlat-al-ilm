<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title_en' => ucfirst(fake()->words(3, true)),
            'title_ar' => 'دورة '.fake()->numberBetween(1, 99),
            'description_en' => fake()->sentence(12),
            'description_ar' => 'وصف الدورة باللغة العربية.',
            'level_min' => 1,
            'level_max' => 5,
            'is_available' => true,
        ];
    }
}
