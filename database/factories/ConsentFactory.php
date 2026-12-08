<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ConsentPurpose;
use App\Models\Consent;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consent>
 */
class ConsentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'consentable_type' => NewsletterSubscriber::class,
            'consentable_id' => NewsletterSubscriber::factory(),
            'purpose' => ConsentPurpose::Newsletter,
            'granted_at' => now(),
        ];
    }
}
