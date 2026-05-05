<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryIds = \App\Models\Category::pluck('id')->all();

        Product::factory()->count(40)->create()->each(function (Product $product) use ($categoryIds): void {
            $selected = collect($categoryIds)
                ->shuffle()
                ->take(rand(1, 2))
                ->values()
                ->all();

            $product->categories()->attach($selected);
        });
    }
}