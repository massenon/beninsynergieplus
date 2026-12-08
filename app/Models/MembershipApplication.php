<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsChanges;
use Database\Factories\MembershipApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle MembershipApplication (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['reference', 'status', 'first_name', 'last_name', 'email', 'phone', 'profession', 'address', 'city', 'interests', 'skills', 'motivations', 'experience', 'decision_reason', 'assigned_to', 'submitted_at', 'last_contact_at'])]
class MembershipApplication extends Model
{
    /** @use HasFactory<MembershipApplicationFactory> */
    use HasFactory, HasPersonalData, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'interests' => 'array',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'last_contact_at' => 'datetime',
            'retention_until' => 'date',
            'anonymized_at' => 'datetime',
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'profession' => 'encrypted',
            'address' => 'encrypted',
            'city' => 'encrypted',
            'skills' => 'encrypted',
            'motivations' => 'encrypted',
            'experience' => 'encrypted',
            'decision_reason' => 'encrypted',
        ];
    }

    protected function personalColumns(): array
    {
        return ['first_name', 'last_name', 'email', 'phone', 'profession', 'address', 'city', 'skills', 'motivations', 'experience', 'decision_reason'];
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
        return 'ADH';
    }

    protected function retentionKey(): ?string
    {
        return 'applications_rejected_months';
    }

    protected function hasAnonymizedAt(): bool
    {
        return true;
    }

    /** Journal : clés non personnelles seulement (SRS-PRIV, NFR-PRIV-01). */
    protected function loggedColumns(): array
    {
        return ['status', 'assigned_to', 'decided_at', 'decided_by', 'interests'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class, 'application_id');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(InternalNote::class, 'notable');
    }

    public function consents(): MorphMany
    {
        return $this->morphMany(Consent::class, 'consentable');
    }

    public function emails(): MorphMany
    {
        return $this->morphMany(OutboundEmail::class, 'mailable');
    }
}
