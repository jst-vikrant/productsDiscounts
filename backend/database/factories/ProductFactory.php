<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $products = [
            ['name' => 'Laptop', 'description' => 'High performance laptop for work and play.'],
            ['name' => 'Smartphone', 'description' => 'Latest smartphone with long battery life.'],
            ['name' => 'Wireless Headphones', 'description' => 'Comfortable wireless headphones with noise cancellation.'],
            ['name' => 'Tablet', 'description' => 'Portable tablet for reading and streaming.'],
            ['name' => 'Smartwatch', 'description' => 'Smartwatch with health and fitness tracking.'],
            ['name' => 'Bluetooth Speaker', 'description' => 'Portable speaker with clear sound.'],
            ['name' => 'Gaming Mouse', 'description' => 'Precision mouse for gaming and productivity.'],
            ['name' => 'Office Chair', 'description' => 'Ergonomic chair for comfortable desk work.'],
            ['name' => 'Backpack', 'description' => 'Durable backpack for travel and school.' ],
            ['name' => 'Running Shoes', 'description' => 'Lightweight shoes for running and training.'],
            ['name' => 'T-Shirt', 'description' => 'Cotton t-shirt for everyday wear.'],
            ['name' => 'Jeans', 'description' => 'Classic denim jeans with a regular fit.'],
            ['name' => 'Coffee Maker', 'description' => 'Easy-to-use coffee maker for fresh coffee.'],
            ['name' => 'Water Bottle', 'description' => 'Reusable water bottle for daily use.'],
            ['name' => 'Desk Lamp', 'description' => 'Adjustable lamp for study and work.'],
            ['name' => 'Wireless Charger', 'description' => 'Fast charger for compatible phones.'],
            ['name' => 'Fitness Tracker', 'description' => 'Track your activity and sleep every day.'],
            ['name' => 'Dress Shirt', 'description' => 'Smart dress shirt for office or events.'],
            ['name' => 'Cookbook', 'description' => 'Recipe book for easy home meals.'],
            ['name' => 'Sunglasses', 'description' => 'Stylish sunglasses for sunny days.'],
        ];

        $product = fake()->randomElement($products);

        return [
            'name' => $product['name'],
            'description' => $product['description'],
            'price' => fake()->randomFloat(2, 10, 999),
        ];
    }
}