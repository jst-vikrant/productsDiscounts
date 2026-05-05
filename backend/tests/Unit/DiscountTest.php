<?php

namespace Tests\Unit;

use App\Enums\DiscountType;
use App\Models\Discount;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_discount_has_fillable_attributes()
    {
        $discount = new Discount();

        $this->assertEquals(['title', 'type', 'value'], $discount->getFillable());
    }

    public function test_discount_casts_type_to_enum()
    {
        $discount = Discount::factory()->create([
            'type' => DiscountType::PERCENTAGE,
            'value' => 10.00,
        ]);

        $this->assertInstanceOf(DiscountType::class, $discount->type);
        $this->assertEquals(DiscountType::PERCENTAGE, $discount->type);
    }

    public function test_discount_casts_value_to_decimal()
    {
        $discount = Discount::factory()->create([
            'value' => 10.50,
        ]);

        $this->assertIsString($discount->value);
        $this->assertEquals('10.50', $discount->value);
    }

    public function test_discount_belongs_to_many_products()
    {
        $discount = Discount::factory()->create();
        $product = Product::factory()->create();

        $discount->products()->attach($product);

        $this->assertInstanceOf(Product::class, $discount->products()->first());
        $this->assertEquals($product->id, $discount->products()->first()->id);
    }
}