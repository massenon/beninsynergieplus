<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Enums\ConsentPurpose;
use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use App\Services\Forms\ConsentRecorder;

/** Désinscription (lien signé de chaque message) : idempotente, retire le consentement. L'adresse reste sous forme chiffrée pour ne pas être réinscrite à l'insu de la personne. */
final class UnsubscribeFromNewsletter
{
    public function __construct(private ConsentRecorder $consents) {}

    public function handle(int $subscriberId): void
    {
        $subscriber = NewsletterSubscriber::query()->find($subscriberId);
        if ($subscriber === null || $subscriber->status === NewsletterStatus::Unsubscribed) {
            return;
        }
        $subscriber->status = NewsletterStatus::Unsubscribed;
        $subscriber->unsubscribed_at = now();
        $subscriber->token_hash = null;
        $subscriber->token_expires_at = null;
        $subscriber->save();
        $this->consents->withdraw($subscriber, ConsentPurpose::Newsletter);
    }
}
