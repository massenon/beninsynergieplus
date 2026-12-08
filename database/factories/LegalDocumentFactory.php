<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LegalDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalDocument>
 */
class LegalDocumentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(1),
            'slug' => fake()->unique()->slug(2),
            'title' => fake()->sentence(3),
            'h1' => fake()->sentence(3),
        ];
    }
}
