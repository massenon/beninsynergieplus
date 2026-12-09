<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Enums\NewsletterStatus;
use App\Models\NewsletterSubscriber;
use App\Notifications\Forms\NewsletterConfirmNotification;
use App\Services\Forms\AdminNotifier;
use App\Support\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Inscription à la lettre d'information, double opt-in (FR-FORM-NL). La réponse affichée est TOUJOURS la même
 * (adresse nouvelle, déjà confirmée ou en attente : pas d'énumération). Rien n'est envoyé à une adresse déjà confirmée,
 * ni au-delà du plafond quotidien par adresse. Le consentement n'est enregistré qu'au clic de confirmation.
 */
final class SubscribeToNewsletter
{
    public const HOURS = 48;

    public function __construct(private AdminNotifier $notifier) {}

    public function handle(string $email, string $source, ?string $ip): void
    {
        $subscriber = NewsletterSubscriber::query()->where('email_hash', Hash::email($email))->first();
        if ($subscriber?->status === NewsletterStatus::Confirmed) {
            return;
        }
        if (! EmailLimiter::hit('newsletter', $email)) {
            return;
        }

        $subscriber ??= new NewsletterSubscriber(['email' => $email]);
        $token = Str::random(40);
        $subscriber->fill(['status' => NewsletterStatus::Pending->value, 'source' => $source]);
        $subscriber->token_hash = hash('sha256', $token);
        $subscriber->token_expires_at = now()->addHours(self::HOURS);
        $subscriber->unsubscribed_at = null;
        $subscriber->ip_hash = Hash::ip($ip);
        $subscriber->refreshRetention();
        $subscriber->save();

        $this->notifier->mail($email, new NewsletterConfirmNotification(
            URL::temporarySignedRoute('newsletter.confirm', now()->addHours(self::HOURS), ['subscriber' => $subscriber->id, 'token' => $token]),
            URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id]),
            self::HOURS,
        ));
    }
}
