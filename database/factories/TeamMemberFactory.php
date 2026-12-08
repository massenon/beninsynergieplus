<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'display_name' => fake()->name(),
            'role_title' => 'Responsable de démonstration',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
