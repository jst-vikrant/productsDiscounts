<?php

namespace Database\Factories;

use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => null, // Will be set
            'product_id' => null, // Will be set
            'quantity' => fake()->numberBetween(1, 10),
            'price_at_purchase' => fake()->randomFloat(2, 10, 1000),
        ];
    }
}