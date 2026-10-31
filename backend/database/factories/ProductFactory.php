<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);

        return [
            'slug' => (string) str($name)->slug(),
            'name' => ucwords($name),
            'short_description' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'product_category_id' => null,
            'pricing_plan_id' => null,
            'product_type' => ProductType::Digital->value,
            'featured_image' => null,
            'gallery' => null,
            'price' => $this->faker->randomElement([49, 99, 149, 299]),
            'sale_price' => null,
            'currency' => 'GHS',
            'is_active' => true,
            'is_featured' => false,
            'purchase_enabled' => true,
            'availability_note' => null,
            'order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function notPurchasable(): static
    {
        return $this->state(['purchase_enabled' => false]);
    }
}
