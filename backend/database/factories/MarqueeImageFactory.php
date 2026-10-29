<?php

namespace Database\Factories;

use App\Models\MarqueeImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarqueeImage>
 */
class MarqueeImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'path' => '/images/marquee/'.$this->faker->unique()->slug().'.jpg',
            'alt_text' => $this->faker->sentence(3),
            'is_active' => true,
            'order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
