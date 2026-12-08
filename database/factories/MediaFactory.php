<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'collection' => 'gallery',
            'directory' => 'media/img',
            'base_name' => 'image-'.fake()->unique()->numerify('####'),
            'extension' => 'webp',
            'widths' => [640],
            'width' => 640,
            'height' => 427,
            'mime' => 'image/webp',
            'size' => fake()->numberBetween(5000, 90000),
            'alt' => 'Photo d\'un atelier de démonstration',
            'title' => 'Atelier de démonstration',
        ];
    }
}
