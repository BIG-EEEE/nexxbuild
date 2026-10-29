<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $filename = $this->faker->unique()->uuid().'.jpg';

        return [
            'disk' => 'public',
            'path' => "/storage/media/{$filename}",
            'filename' => $filename,
            'original_filename' => $this->faker->word().'.jpg',
            'mime_type' => 'image/jpeg',
            'size' => $this->faker->numberBetween(20_000, 900_000),
            'width' => 1600,
            'height' => 900,
            'alt_text' => $this->faker->sentence(3),
            'title' => null,
            'caption' => null,
            'description' => null,
            'uploaded_by' => null,
        ];
    }

    public function svg(): static
    {
        return $this->state(fn () => [
            'path' => '/storage/media/'.$this->faker->unique()->uuid().'.svg',
            'mime_type' => 'image/svg+xml',
            'width' => null,
            'height' => null,
        ]);
    }
}
