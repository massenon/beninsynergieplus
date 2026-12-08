<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donation;
use App\Models\DonationCertificate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationCertificate>
 */
class DonationCertificateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory(),
            'number' => 'ATT-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'verification_code' => Str::upper(Str::random(12)),
            'issued_at' => now(),
        ];
    }
}
