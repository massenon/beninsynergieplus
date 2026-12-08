<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialLink>
 */
class SocialLinkFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'network' => 'facebook',
            'label' => 'BESYP sur Facebook',
            'url' => 'https://example.invalid/besyp',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
