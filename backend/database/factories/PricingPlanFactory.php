<?php

namespace Database\Factories;

use App\Models\PricingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingPlan>
 */
class PricingPlanFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'pricing_category_id' => null,
            'project_id' => null,
            'slug' => (string) str($name)->slug(),
            'name' => ucwords($name),
            'eyebrow' => null,
            'short_description' => $this->faker->sentence(),
            'long_description' => null,
            'price_display_mode' => 'fixed',
            'billing_label' => 'one-time',
            'cta_label' => 'Start a project',
            'cta_url' => '/contact',
            'is_featured' => false,
            'is_active' => true,
            'order' => 0,
            'note' => null,
            'delivery_timeframe' => null,
            'revisions_info' => null,
            'suitability_text' => null,
            'image_path' => null,
        ];
    }

    public function customQuote(): static
    {
        return $this->state(['price_display_mode' => 'custom_quote']);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
