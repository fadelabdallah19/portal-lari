<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(100_000, 500_000);

        return [
            'user_id' => User::factory(),
            'code' => strtoupper(fake()->unique()->bothify('ORD-####??')),
            'subtotal' => $total,
            'discount' => 0,
            'fee' => 0,
            'total' => $total,
            'status' => OrderStatus::Pending,
            'expires_at' => now()->addDay(),
        ];
    }
}
