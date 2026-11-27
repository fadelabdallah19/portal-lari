<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'user_id' => User::factory(),
            'event_id' => Event::factory(),
            'category_id' => Category::factory(),
            'rpc_slot_id' => null,
            'participant_name' => fake()->name(),
            'participant_email' => fake()->safeEmail(),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'jersey_size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'bib' => null,
            'status' => RegistrationStatus::Pending,
            'price' => fake()->numberBetween(100_000, 500_000),
            'proxy_name' => null,
            'waiver_accepted_at' => now(),
        ];
    }

    /**
     * Indicate that the registration has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RegistrationStatus::Paid,
        ]);
    }

    /**
     * Indicate that the registration has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RegistrationStatus::Cancelled,
        ]);
    }
}
