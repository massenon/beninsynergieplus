<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Enums\ConsentPurpose;
use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use App\Services\Forms\ConsentRecorder;

/** Confirmation par lien (double opt-in) : jeton haché, usage unique, durée limitée. */
final class ConfirmNewsletterSubscription
{
    public const CONFIRMED = 'confirmed';

    public const INVALID = 'invalid';

    public function __construct(private ConsentRecorder $consents) {}

    public function handle(int $subscriberId, string $token, ?string $ip): string
    {
        $subscriber = NewsletterSubscriber::query()->find($subscriberId);
        if ($subscriber === null || $subscriber->status !== NewsletterStatus::Pending || $subscriber->token_hash === null
            || ! hash_equals($subscriber->token_hash, hash('sha256', $token))
            || $subscriber->token_expires_at === null || $subscriber->token_expires_at->isPast()) {
            return self::INVALID;
        }

        $subscriber->status = NewsletterStatus::Confirmed;
        $subscriber->confirmed_at = now();
        $subscriber->token_hash = null;
        $subscriber->token_expires_at = null;
        $subscriber->save();
        $this->consents->grant($subscriber, ConsentPurpose::Newsletter, $ip);

        return self::CONFIRMED;
    }
}
