<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Program;
use App\Models\ProgramPillar;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramPillar>
 */
class ProgramPillarFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'program_id' => Program::factory(),
            'position' => fake()->numberBetween(1, 50),
            'title' => fake()->sentence(4),
            'text' => fake()->sentence(8),
        ];
    }
}
