<?php

namespace Database\Factories;

use App\Models\PricingPlan;
use App\Models\PricingPlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingPlanPrice>
 */
class PricingPlanPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pricing_plan_id' => PricingPlan::factory(),
            'currency' => 'GHS',
            'amount' => $this->faker->randomFloat(2, 500, 20000),
        ];
    }
}
