<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DonationFund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationFund>
 */
class DonationFundFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => fake()->words(3, true),
            'currency' => 'XOF',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
