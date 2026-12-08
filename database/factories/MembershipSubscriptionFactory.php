<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Member;
use App\Models\MembershipSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipSubscription>
 */
class MembershipSubscriptionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => now()->endOfYear()->toDateString(),
            'status' => SubscriptionStatus::Pending,
        ];
    }
}
