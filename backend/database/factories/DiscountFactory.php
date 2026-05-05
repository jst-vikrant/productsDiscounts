<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Discount>
 */
class DiscountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titles = [
            'Summer Sale',
            'New Customer Discount',
            'Black Friday Deal',
            'Clearance Offer',
            'Holiday Savings',
            'Weekend Special',
            'Back to School Discount',
            'Friends & Family Offer',
            'Free Shipping Promo',
            'Limited Time Sale',
            'Spring Discount',
            'VIP Customer Offer',
            'End of Season Sale',
            'Buy More Save More',
            'Last Chance Deal',
            'Flash Sale',
            'Member Discount',
            'Sitewide Savings',
            'Holiday Bundle',
            'Early Bird Offer',
        ];

        return [
            'title' => fake()->randomElement($titles),
            'type' => fake()->randomElement(DiscountType::cases()),
            'value' => fake()->randomFloat(2, 5, 50),
        ];
    }
}