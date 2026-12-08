<?php

namespace Database\Factories;

use App\Enums\StaffRequestStatus;
use App\Models\Event;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffRequest>
 */
class StaffRequestFactory extends Factory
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
            'requested_by' => User::factory(),
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'desk' => fake()->randomElement(['Meja 1', 'Meja 2', 'Meja 3']),
            'status' => StaffRequestStatus::Pending,
            'reviewed_by' => null,
            'review_note' => null,
            'reviewed_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => StaffRequestStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => StaffRequestStatus::Rejected,
            'review_note' => 'Data petugas belum lengkap.',
            'reviewed_at' => now(),
        ]);
    }
}
