<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $revoked_at
 * @property string $token_hash
 *
 * Invitation à créer un compte d'administration. Le jeton n'est jamais stocké en clair (SHA-256) ;
 * le lien est signé, expire (72 h par défaut) et ne sert qu'une fois.
 */
class UserInvitation extends Model
{
    protected $fillable = ['name', 'email', 'role', 'token_hash', 'invited_by', 'expires_at', 'accepted_at', 'revoked_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** Crée l'invitation et renvoie [modèle, lien signé]. Toute invitation en attente pour la même adresse est révoquée. */
    public static function issue(string $name, string $email, string $role, ?User $by): array
    {
        static::query()->where('email', $email)->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);

        $token = Str::random(48);
        $invitation = static::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'token_hash' => hash('sha256', $token),
            'invited_by' => $by?->getKey(),
            'expires_at' => now()->addHours((int) config('besyp.security.invitation_hours')),
        ]);

        return [$invitation, $invitation->link($token)];
    }

    /** Lien signé (valable jusqu'à `expires_at`). */
    public function link(string $token): string
    {
        return URL::temporarySignedRoute('invitation.show', $this->expires_at, ['invitation' => $this->getKey(), 'token' => $token]);
    }

    public function matches(string $token): bool
    {
        return hash_equals($this->token_hash, hash('sha256', $token));
    }

    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function status(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'acceptée',
            $this->revoked_at !== null => 'révoquée',
            $this->expires_at->isPast() => 'expirée',
            default => 'en attente',
        };
    }
}
