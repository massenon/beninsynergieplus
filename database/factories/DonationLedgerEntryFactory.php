<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LedgerEntryType;
use App\Models\Donation;
use App\Models\DonationLedgerEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationLedgerEntry>
 */
class DonationLedgerEntryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory(),
            'type' => LedgerEntryType::Received,
            'amount' => 10000,
            'occurred_at' => now(),
        ];
    }
}
