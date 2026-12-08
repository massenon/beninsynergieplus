<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProgramKind;
use App\Models\Program;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kind' => ProgramKind::Axis,
            'title' => fake()->sentence(3),
            'summary' => fake()->sentence(10),
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
