<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FaqGroup;
use App\Models\FaqItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FaqItem>
 */
class FaqItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'faq_group_id' => FaqGroup::factory(),
            'question' => fake()->sentence(6).' ?',
            'answer' => '<p>'.fake()->paragraph().'</p>',
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
