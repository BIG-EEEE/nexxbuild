<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(4);

        return [
            'title' => rtrim($title, '.'),
            'slug' => (string) str($title)->slug(),
            'excerpt' => $this->faker->sentence(20),
            'content' => [
                ['id' => (string) Str::uuid(), 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Overview']],
                ['id' => (string) Str::uuid(), 'type' => 'paragraph', 'data' => ['html' => '<p>'.$this->faker->paragraph().'</p>']],
            ],
            'template' => 'blank',
            'author_id' => User::factory(),
            'featured_image' => null,
            'featured_image_alt' => null,
            'status' => 'draft',
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state([
            'status' => 'published',
            'published_at' => now()->addWeek(),
        ]);
    }
}
