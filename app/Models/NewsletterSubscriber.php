<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NewsletterStatus;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsChanges;
use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Modèle NewsletterSubscriber (voir docs/BASE_DE_DONNEES.md).
 *
 * @property NewsletterStatus $status
 * @property Carbon|null $token_expires_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property string|null $token_hash
 */
#[Fillable(['email', 'status', 'source'])]
class NewsletterSubscriber extends Model
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use HasFactory, HasPersonalData, LogsChanges;

    protected function casts(): array
    {
        return [
            'status' => NewsletterStatus::class,
            'token_expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'retention_until' => 'date',
            'email' => 'encrypted',
        ];
    }

    protected function personalColumns(): array
    {
        return ['email'];
    }

    protected function emailColumn(): string
    {
        return 'email';
    }

    protected function emailHashColumn(): string
    {
        return 'email_hash';
    }

    protected function referencePrefix(): ?string
    {
        return null;
    }

    protected function retentionKey(): ?string
    {
        return 'newsletter_unconfirmed_days';
    }

    protected function hasAnonymizedAt(): bool
    {
        return false;
    }

    /** Journal : clés non personnelles seulement (SRS-PRIV, NFR-PRIV-01). */
    protected function loggedColumns(): array
    {
        return ['status', 'confirmed_at', 'unsubscribed_at', 'source'];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class, 'subscriber_id');
    }

    public function consents(): MorphMany
    {
        return $this->morphMany(Consent::class, 'consentable');
    }
}
