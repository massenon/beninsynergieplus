<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Stat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stat>
 */
class StatFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(1),
            'label' => fake()->words(2, true),
            'value' => fake()->numberBetween(1, 500),
            'scope' => 'home',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
