<?php

namespace Database\Factories;

use App\Models\NavigationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NavigationItem>
 */
class NavigationItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label' => $this->faker->unique()->word(),
            'href' => '/'.$this->faker->slug(),
            'group' => 'primary',
            'is_active' => true,
            'is_external' => false,
            'open_in_new_tab' => false,
            'order' => 0,
        ];
    }
}
