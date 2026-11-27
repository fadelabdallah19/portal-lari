<?php

namespace Database\Factories;

use App\Enums\OrganizerStatus;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organizer>
 */
class OrganizerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'status' => OrganizerStatus::Verified,
            'documents' => [],
            'review_note' => null,
            'verified_at' => now(),
        ];
    }

    /**
     * Indicate that the organizer is awaiting verification.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrganizerStatus::Pending,
            'verified_at' => null,
        ]);
    }
}
