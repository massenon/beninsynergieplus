<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContactMessage;
use App\Models\OutboundEmail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OutboundEmail>
 */
class OutboundEmailFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'mailable_type' => ContactMessage::class,
            'mailable_id' => ContactMessage::factory(),
            'subject' => fake()->sentence(4),
        ];
    }
}
