<?php

namespace Database\Factories;

use App\Models\JerseySize;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JerseySize>
 */
class JerseySizeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'size' => fake()->unique()->bothify('S?'),
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
