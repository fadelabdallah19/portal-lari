<?php

namespace Database\Factories;

use App\Enums\PromoType;
use App\Models\Event;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromoCode>
 */
class PromoCodeFactory extends Factory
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
            'code' => strtoupper(fake()->unique()->bothify('RUN##??')),
            'type' => PromoType::Percent,
            'value' => 10,
            'max_use' => 100,
            'used' => 0,
        ];
    }
}
