<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DataRequestStatus;
use App\Enums\DataRequestType;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsChanges;
use Database\Factories\DataRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle DataRequest (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['reference', 'type', 'requester_email', 'status', 'received_at', 'due_at', 'closed_at', 'handled_by', 'outcome', 'contact_message_id'])]
class DataRequest extends Model
{
    /** @use HasFactory<DataRequestFactory> */
    use HasFactory, HasPersonalData, LogsChanges;

    protected function casts(): array
    {
        return [
            'type' => DataRequestType::class,
            'status' => DataRequestStatus::class,
            'received_at' => 'datetime',
            'due_at' => 'date',
            'closed_at' => 'datetime',
            'requester_email' => 'encrypted',
        ];
    }

    protected function personalColumns(): array
    {
        return ['requester_email'];
    }

    protected function emailColumn(): string
    {
        return 'requester_email';
    }

    protected function emailHashColumn(): string
    {
        return 'requester_email_hash';
    }

    protected function referencePrefix(): ?string
    {
        return 'DRT';
    }

    protected function retentionKey(): ?string
    {
        return null;
    }

    protected function hasAnonymizedAt(): bool
    {
        return false;
    }

    /** Journal : clés non personnelles seulement (SRS-PRIV, NFR-PRIV-01). */
    protected function loggedColumns(): array
    {
        return ['type', 'status', 'handled_by', 'closed_at'];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function contactMessage(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class, 'contact_message_id');
    }
}
