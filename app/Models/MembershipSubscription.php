<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Models\Concerns\LogsChanges;
use Database\Factories\MembershipSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle MembershipSubscription (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['member_id', 'period_start', 'period_end', 'amount', 'currency', 'status', 'paid_at', 'donation_id', 'note'])]
class MembershipSubscription extends Model
{
    /** @use HasFactory<MembershipSubscriptionFactory> */
    use HasFactory, LogsChanges;

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'integer',
            'status' => SubscriptionStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }
}
