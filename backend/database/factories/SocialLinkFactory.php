<?php

namespace Database\Factories;

use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialLink>
 */
class SocialLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label' => $this->faker->unique()->word(),
            'url' => $this->faker->url(),
            'icon' => null,
            'is_active' => true,
            'order' => 0,
        ];
    }
}
