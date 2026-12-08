<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SectionType;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'type' => SectionType::RichText,
            'position' => fake()->unique()->numberBetween(1, 30000),
            'data' => ['heading' => fake()->sentence(3), 'text' => fake()->paragraph()],
        ];
    }
}
