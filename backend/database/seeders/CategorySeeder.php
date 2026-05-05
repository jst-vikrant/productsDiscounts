<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Parent categories
        $electronics = Category::create(['name' => 'Electronics']);
        $clothing = Category::create(['name' => 'Clothing']);
        $books = Category::create(['name' => 'Books']);

        // Child categories
        Category::create(['name' => 'Laptops', 'parent_id' => $electronics->id]);
        Category::create(['name' => 'Smartphones', 'parent_id' => $electronics->id]);
        Category::create(['name' => 'Headphones', 'parent_id' => $electronics->id]);

        Category::create(['name' => 'Men\'s Clothing', 'parent_id' => $clothing->id]);
        Category::create(['name' => 'Women\'s Clothing', 'parent_id' => $clothing->id]);
        Category::create(['name' => 'Shoes', 'parent_id' => $clothing->id]);

        Category::create(['name' => 'Fiction', 'parent_id' => $books->id]);
        Category::create(['name' => 'Non-Fiction', 'parent_id' => $books->id]);
        Category::create(['name' => 'Textbooks', 'parent_id' => $books->id]);
    }
}