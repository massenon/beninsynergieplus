<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NavigationMenu;
use App\Models\NavigationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NavigationItem>
 */
class NavigationItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'menu' => NavigationMenu::Header,
            'label' => fake()->words(2, true),
            'url' => '/'.fake()->slug(1),
            'position' => fake()->numberBetween(1, 50),
        ];
    }
}
