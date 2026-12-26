<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Book> */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title_en' => ucfirst(fake()->words(3, true)),
            'title_ar' => 'كتاب '.fake()->numberBetween(1, 99),
            'author_en' => fake()->name(),
            'author_ar' => 'مؤلف',
            'level' => 1,
            'is_available' => true,
            'is_required' => false,
        ];
    }
}
