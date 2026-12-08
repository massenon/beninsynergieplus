<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterDelivery>
 */
class NewsletterDeliveryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'campaign_id' => NewsletterCampaign::factory(),
            'subscriber_id' => NewsletterSubscriber::factory(),
            'status' => DeliveryStatus::Queued,
        ];
    }
}
