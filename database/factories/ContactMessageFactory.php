<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reference' => 'MSG-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'status' => ContactStatus::New,
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@example.invalid',
            'subject' => 'general',
            'message' => fake()->paragraph(),
        ];
    }
}
