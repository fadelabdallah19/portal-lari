<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\City;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $words = fake()->unique()->words(3);
        $name = is_array($words) ? implode(' ', $words) : $words;

        return [
            'organizer_id' => Organizer::factory(),
            'city_id' => City::factory(),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => Str::title($name),
            'description' => fake()->paragraph(),
            'start_at' => now()->addMonths(2)->setTime(6, 0),
            'registration_close' => now()->addMonth()->toDateString(),
            'venue' => fake()->address(),
            'gpx_path' => null,
            'status' => EventStatus::Published,
            'published_at' => now(),
        ];
    }

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Event $event) {
            if (blank($event->qr_secret)) {
                $event->forceFill(['qr_secret' => Str::random(64)]);
            }
        });
    }

    /**
     * Indicate that the event is still a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the event is awaiting review.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Submitted,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the event has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EventStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => fake()->sentence(),
        ]);
    }
}
