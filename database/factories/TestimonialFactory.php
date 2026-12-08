<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'quote' => fake()->paragraph(),
            'author_label' => 'Anonyme',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
