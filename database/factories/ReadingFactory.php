<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Reading>
 */
class ReadingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('-60 days')->format('Y-m-d'),
            'title' => rtrim(fake()->sentence(5), '.'),
            'category_id' => \App\Models\Category::factory(),
            'content' => "## ".fake()->sentence()."\n\n".implode("\n\n", fake()->paragraphs(6)),
        ];
    }
}
