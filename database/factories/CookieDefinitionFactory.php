<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CookieDefinition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CookieDefinition>
 */
class CookieDefinitionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->slug(1),
            'purpose' => fake()->sentence(5),
            'duration' => '12 mois',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
