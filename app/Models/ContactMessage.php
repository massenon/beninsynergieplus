<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactStatus;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle ContactMessage (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['reference', 'status', 'name', 'email', 'phone', 'subject', 'message', 'source_page', 'assigned_to', 'last_contact_at'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory, HasPersonalData, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'replied_at' => 'datetime',
            'last_contact_at' => 'datetime',
            'retention_until' => 'date',
            'name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'message' => 'encrypted',
        ];
    }

    protected function personalColumns(): array
    {
        return ['name', 'email', 'phone', 'message'];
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
        return 'MSG';
    }

    protected function retentionKey(): ?string
    {
        return 'messages_archived_months';
    }

    protected function hasAnonymizedAt(): bool
    {
        return true;
    }

    /** Journal : clés non personnelles seulement (SRS-PRIV, NFR-PRIV-01). */
    protected function loggedColumns(): array
    {
        return ['status', 'subject', 'assigned_to', 'replied_at', 'source_page'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(InternalNote::class, 'notable');
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(OutboundEmail::class, 'mailable');
    }

    public function consents(): MorphMany
    {
        return $this->morphMany(Consent::class, 'consentable');
    }
}
