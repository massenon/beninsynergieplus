<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MemberAssociation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberAssociation>
 */
class MemberAssociationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'slug' => fake()->unique()->slug(2),
            'city' => fake()->city(),
            'position' => fake()->numberBetween(1, 200),
        ];
    }
}
