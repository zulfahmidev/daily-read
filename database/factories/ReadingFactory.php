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
            'category' => fake()->randomElement(['Philosophy', 'Science', 'History', 'Productivity', 'Technology']),
            'content' => "## ".fake()->sentence()."\n\n".implode("\n\n", fake()->paragraphs(6)),
            'liked' => false,
        ];
    }

    public function liked(): static
    {
        return $this->state(['liked' => true]);
    }
}
