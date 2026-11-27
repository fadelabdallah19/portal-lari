<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\JerseyStock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JerseyStock>
 */
class JerseyStockFactory extends Factory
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
            'size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'prepared' => fake()->numberBetween(0, 100),
        ];
    }
}
