<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\RacepackItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RacepackItem>
 */
class RacepackItemFactory extends Factory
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
            'name' => fake()->randomElement(['BIB', 'Jersey', 'Goodie Bag', 'Medali']),
        ];
    }
}
