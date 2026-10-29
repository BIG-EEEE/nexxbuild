<?php

namespace Database\Factories;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductCategory>
 */
class ProductCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'slug' => (string) str($name)->slug(),
            'name' => ucwords($name),
            'description' => $this->faker->sentence(),
            'is_active' => true,
            'order' => 0,
        ];
    }
}
