<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Models\User;
use App\Notifications\Forms\MemberAccountExistsNotification;
use App\Notifications\Forms\MemberActivationNotification;
use App\Services\Forms\AdminNotifier;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Inscription ouverte d'un membre (D-05, D-19) : compte `users` avec le rôle `membre`, e-mail NON vérifié et mot de passe
 * inutilisable tant que la personne n'a pas cliqué sur le lien signé (vérification de l'e-mail + choix du mot de passe).
 * Si l'adresse a déjà un compte, rien n'est créé : un e-mail « vous avez déjà un compte » part à la place, et la réponse
 * affichée reste identique (pas d'énumération).
 */
final class CreateMemberAccount
{
    public const HOURS = 48;

    public function __construct(private AdminNotifier $notifier) {}

    public function handle(string $firstName, string $lastName, string $email): void
    {
        $existing = User::withTrashed()->where('email', $email)->first();
        if ($existing !== null) {
            if ($existing->trashed() || ! $existing->is_active) {
                return;
            }
            $this->notifier->mail($email, new MemberAccountExistsNotification(route('login'), route('password.request')));

            return;
        }

        $user = new User(['name' => trim($firstName.' '.$lastName), 'email' => $email, 'password' => Str::random(40)]);
        $user->save();
        $user->assignRole((string) config('besyp.member_role'));

        $this->notifier->mail($email, new MemberActivationNotification(self::link($user), self::HOURS));
    }

    public static function link(User $user): string
    {
        return URL::temporarySignedRoute('member.activation', now()->addHours(self::HOURS), ['user' => $user->id, 'h' => substr(sha1((string) $user->password), 0, 12)]);
    }
}
