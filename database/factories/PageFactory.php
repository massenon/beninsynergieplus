<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'key' => 'page-'.fake()->unique()->numerify('####'),
            'slug' => fake()->unique()->slug(2),
            'title' => fake()->sentence(3),
            'h1' => fake()->sentence(4),
            'status' => PublicationStatus::Draft,
        ];
    }
}
