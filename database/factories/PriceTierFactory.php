<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\PriceTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceTier>
 */
class PriceTierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'label' => 'normal',
            'price' => fake()->numberBetween(100_000, 500_000),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
        ];
    }

    /**
     * Indicate that the price tier is an early bird tier.
     */
    public function earlyBird(): static
    {
        return $this->state(fn (array $attributes) => [
            'label' => 'early_bird',
            'price' => fake()->numberBetween(75_000, 400_000),
        ]);
    }
}
