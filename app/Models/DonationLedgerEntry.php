<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerEntryType;
use App\Models\Concerns\LogsChanges;
use Database\Factories\DonationLedgerEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle DonationLedgerEntry (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['donation_id', 'type', 'amount', 'currency', 'occurred_at', 'reconciled_at', 'reconciled_by', 'note', 'created_by'])]
class DonationLedgerEntry extends Model
{
    /** @use HasFactory<DonationLedgerEntryFactory> */
    use HasFactory, LogsChanges;

    protected function casts(): array
    {
        return [
            'type' => LedgerEntryType::class,
            'amount' => 'integer',
            'occurred_at' => 'datetime',
            'reconciled_at' => 'datetime',
        ];
    }

    /** Journal en ajout seul : une écriture ne se modifie ni ne se supprime (corriger = écriture inverse). */
    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
