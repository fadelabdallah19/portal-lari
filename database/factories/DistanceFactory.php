<?php

namespace Database\Factories;

use App\Models\Distance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Distance>
 */
class DistanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('##K'),
            'km' => fake()->randomFloat(2, 5, 42),
        ];
    }
}
