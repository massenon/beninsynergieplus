<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Enums\PaymentMethod;
use App\Models\Donation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reference' => 'DON-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'status' => DonationStatus::Pending,
            'gateway' => DonationGateway::RecordOnly,
            'payment_method' => PaymentMethod::MobileMoney,
            'amount' => fake()->numberBetween(2, 100) * 1000,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->userName().'@example.invalid',
        ];
    }
}
