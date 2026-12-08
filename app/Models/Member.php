<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MemberStatus;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsChanges;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle Member (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['member_number', 'application_id', 'user_id', 'first_name', 'last_name', 'email', 'phone', 'city', 'status', 'joined_at', 'left_at', 'end_reason', 'created_by'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasPersonalData, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => MemberStatus::class,
            'joined_at' => 'date',
            'left_at' => 'date',
            'retention_until' => 'date',
            'anonymized_at' => 'datetime',
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'city' => 'encrypted',
            'end_reason' => 'encrypted',
        ];
    }

    protected function personalColumns(): array
    {
        return ['first_name', 'last_name', 'email', 'phone', 'city', 'end_reason'];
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
        return 'members_months';
    }

    protected function hasAnonymizedAt(): bool
    {
        return true;
    }

    /** Journal : clés non personnelles seulement (SRS-PRIV, NFR-PRIV-01). */
    protected function loggedColumns(): array
    {
        return ['status', 'joined_at', 'left_at', 'member_number'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(MembershipApplication::class, 'application_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(MembershipSubscription::class, 'member_id')->orderBy('period_start');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(InternalNote::class, 'notable');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(MemberProfile::class, 'member_id');
    }
}
