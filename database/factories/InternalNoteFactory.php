<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContactMessage;
use App\Models\InternalNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternalNote>
 */
class InternalNoteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'notable_type' => ContactMessage::class,
            'notable_id' => ContactMessage::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
