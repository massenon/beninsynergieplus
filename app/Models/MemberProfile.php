<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Database\Factories\MemberProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle MemberProfile (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['user_id', 'member_id', 'phone', 'city', 'interests', 'newsletter_opt_in'])]
class MemberProfile extends Model
{
    /** @use HasFactory<MemberProfileFactory> */
    use HasFactory, LogsChanges;

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'city' => 'encrypted',
            'interests' => 'array',
            'newsletter_opt_in' => 'boolean',
        ];
    }

    /** Journal : clés non personnelles seulement. */
    protected function loggedColumns(): array
    {
        return ['member_id', 'newsletter_opt_in'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }
}
