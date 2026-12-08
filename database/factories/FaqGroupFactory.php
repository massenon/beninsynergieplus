<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FaqGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FaqGroup>
 */
class FaqGroupFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(1),
            'label' => fake()->words(2, true),
        ];
    }
}
