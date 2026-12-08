<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Media;
use App\Models\Poster;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Poster>
 */
class PosterFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'media_id' => Media::factory(),
            'title' => fake()->sentence(4),
            'label' => 'Campagne',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
