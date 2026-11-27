<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Distance;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'distance_id' => Distance::factory(),
            'name' => fake()->unique()->words(2, true),
            'bib_prefix' => (string) fake()->numberBetween(1, 42),
            'quota' => fake()->numberBetween(50, 500),
            'min_age' => fake()->numberBetween(12, 18),
            'cutoff_minutes' => fake()->randomElement([120, 240, 360]),
        ];
    }
}
