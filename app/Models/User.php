<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

/**
 * Compte unique pour l'administration ET (plus tard) l'espace membre : ce qui les
 * distingue est le rôle (le rôle « membre » n'ouvre jamais l'administration).
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    /** Valeurs par défaut en mémoire (alignées sur les défauts de la migration). */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Historique des mots de passe : chaque nouveau mot de passe (création ou changement) est mémorisé,
        // seuls les N derniers sont conservés (SL-11). `saveQuietly()` est utilisé pour un simple rehachage.
        static::created(fn (User $user) => $user->rememberPassword());
        static::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                $user->rememberPassword();
            }
        });
    }

    /** Mémorise l'empreinte courante et ne garde que les N dernières. */
    private function rememberPassword(): void
    {
        $this->passwordHistories()->create(['password' => $this->password]);
        $keep = (int) config('besyp.security.password_history');
        $old = $this->passwordHistories()->latest('id')->skip($keep)->take(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            $this->passwordHistories()->whereIn('id', $old)->delete();
        }
    }

    /** @return HasMany<PasswordHistory, $this> */
    public function passwordHistories(): HasMany
    {
        return $this->hasMany(PasswordHistory::class);
    }

    /** @return HasMany<KnownDevice, $this> */
    public function knownDevices(): HasMany
    {
        return $this->hasMany(KnownDevice::class);
    }

    /** Vrai si le compte porte au moins un rôle d'administration. */
    public function isAdministrator(): bool
    {
        return $this->hasAnyRole(config('besyp.admin_roles'));
    }

    public function isMember(): bool
    {
        return $this->hasRole(config('besyp.member_role'));
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** Journal : jamais de mot de passe, de jeton ni de secret 2FA (SL-54). */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('users')
            ->logOnly(['name', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
