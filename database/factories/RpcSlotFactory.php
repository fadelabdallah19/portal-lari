<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\RpcSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RpcSlot>
 */
class RpcSlotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = now()->addMonth();

        return [
            'event_id' => Event::factory(),
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(17, 0),
            'location' => fake()->address(),
            'capacity' => fake()->numberBetween(50, 500),
        ];
    }
}
