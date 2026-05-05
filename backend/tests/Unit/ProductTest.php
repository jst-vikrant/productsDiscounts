<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_has_fillable_attributes()
    {
        $product = new Product();

        $this->assertEquals(['name', 'description', 'price'], $product->getFillable());
    }

    public function test_product_casts_price_to_decimal()
    {
        $product = Product::factory()->create([
            'price' => 99.99,
        ]);

        $this->assertIsString($product->price);
        $this->assertEquals('99.99', $product->price);
    }

    public function test_product_belongs_to_many_discounts()
    {
        $product = Product::factory()->create();
        $discount = Discount::factory()->create();

        $product->discounts()->attach($discount);

        $this->assertInstanceOf(Discount::class, $product->discounts()->first());
        $this->assertEquals($discount->id, $product->discounts()->first()->id);
    }

    public function test_product_belongs_to_many_categories()
    {
        $product = Product::factory()->create();
        $category = Category::factory()->create();

        $product->categories()->attach($category);

        $this->assertInstanceOf(Category::class, $product->categories()->first());
        $this->assertEquals($category->id, $product->categories()->first()->id);
    }

    public function test_product_has_one_inventory()
    {
        $product = Product::factory()->create();
        $inventory = Inventory::factory()->create(['product_id' => $product->id]);

        $this->assertInstanceOf(Inventory::class, $product->inventory);
        $this->assertEquals($inventory->id, $product->inventory->id);
    }

    public function test_product_has_many_order_items()
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);
        $orderItem = OrderItem::factory()->create([
            'product_id' => $product->id,
            'order_id' => $order->id,
        ]);

        $this->assertInstanceOf(OrderItem::class, $product->orderItems()->first());
        $this->assertEquals($orderItem->id, $product->orderItems()->first()->id);
    }
}