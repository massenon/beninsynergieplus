<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DataRequestType;
use App\Models\DataRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DataRequest>
 */
class DataRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reference' => 'DRT-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'type' => DataRequestType::Access,
            'requester_email' => fake()->unique()->userName().'@example.invalid',
            'received_at' => now(),
            'due_at' => now()->addMonth()->toDateString(),
        ];
    }
}
