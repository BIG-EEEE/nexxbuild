<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(6);

        return [
            'title' => rtrim($title, '.'),
            'slug' => (string) str($title)->slug(),
            'excerpt' => $this->faker->sentence(20),
            'content' => [
                ['id' => (string) Str::uuid(), 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'Overview']],
                ['id' => (string) Str::uuid(), 'type' => 'paragraph', 'data' => ['html' => '<p>'.$this->faker->paragraph().'</p>']],
                ['id' => (string) Str::uuid(), 'type' => 'paragraph', 'data' => ['html' => '<p>'.$this->faker->paragraph().'</p>']],
            ],
            'post_category_id' => null,
            'author_id' => User::factory(),
            'featured_image' => null,
            'featured_image_alt' => null,
            'status' => 'draft',
            'published_at' => null,
            'is_featured' => false,
            'reading_time' => 3,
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

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
