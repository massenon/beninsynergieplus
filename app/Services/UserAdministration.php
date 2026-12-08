<?php

namespace App\Services;

use App\Actions\Security\ResetTwoFactor;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\Security\AccountInvitationNotification;
use App\Notifications\Security\RoleChangedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

/**
 * Règles métier de gestion des comptes d'administration (ROLES_ET_PERMISSIONS RP-05/08/09, SL-03).
 * Chaque méthode vérifie les permissions DE L'ACTEUR (jamais celles du navigateur), refuse les cas dangereux
 * (soi-même, dernier super-administrateur, compte plus privilégié) et journalise. Les erreurs sont des DomainException
 * dont le message est affichable tel quel.
 */
class UserAdministration
{
    /** Rôles qu'un utilisateur disposant seulement de `users.create` peut proposer ; les autres exigent `roles.assign`. */
    public const SELF_SERVICE_ROLES = ['editor', 'member-manager', 'viewer'];

    public const ROLE_LABELS = [
        'super-admin' => 'Super administrateur',
        'admin' => 'Administrateur',
        'editor' => 'Éditeur de contenu',
        'member-manager' => 'Gestionnaire des membres et dons',
        'viewer' => 'Lecteur',
    ];

    /** @return array<int, string> rôles que cet acteur peut attribuer à l'invitation */
    public function assignableRoles(User $actor): array
    {
        return $actor->can('roles.assign') ? config('besyp.admin_roles') : self::SELF_SERVICE_ROLES;
    }

    /** @return array{0: UserInvitation, 1: string} */
    public function invite(User $actor, string $name, string $email, string $role): array
    {
        $this->allow($actor, 'users.create');
        if (! in_array($role, $this->assignableRoles($actor), true)) {
            throw new DomainException("Vous ne pouvez pas attribuer le rôle « {$this->roleLabel($role)} ».");
        }

        $email = mb_strtolower(trim($email));
        if (User::withTrashed()->where('email', $email)->exists()) {
            throw new DomainException('Cette adresse e-mail est déjà associée à un compte.');
        }

        [$invitation, $link] = UserInvitation::issue(trim($name), $email, $role, $actor);

        Notification::route('mail', $email)->notify(new AccountInvitationNotification(
            $link, $this->roleLabel($role), (int) config('besyp.security.invitation_hours'),
        ));

        activity('users')->causedBy($actor)->performedOn($invitation)->event('invited')
            ->withProperties(['role' => $role, 'email_domain' => substr(strrchr($email, '@') ?: '@', 1)])
            ->log('Invitation envoyée');

        return [$invitation, $link];
    }

    public function revokeInvitation(User $actor, UserInvitation $invitation): void
    {
        $this->allow($actor, 'users.create');
        if ($invitation->accepted_at === null && $invitation->revoked_at === null) {
            $invitation->forceFill(['revoked_at' => now()])->save();
            activity('users')->causedBy($actor)->performedOn($invitation)->event('invitation_revoked')->log('Invitation révoquée');
        }
    }

    public function resendInvitation(User $actor, UserInvitation $invitation): void
    {
        $this->allow($actor, 'users.create');
        if ($invitation->accepted_at !== null) {
            throw new DomainException('Cette invitation a déjà été acceptée.');
        }
        $this->invite($actor, $invitation->name, $invitation->email, $invitation->role);
    }

    public function rename(User $actor, User $target, string $name): void
    {
        $this->allow($actor, 'users.update');
        $this->assertManageable($actor, $target);
        $target->forceFill(['name' => trim($name)])->save();
    }

    public function changeRole(User $actor, User $target, string $role): void
    {
        $this->allow($actor, 'roles.assign');
        if (! in_array($role, config('besyp.admin_roles'), true) || ! Role::where('name', $role)->exists()) {
            throw new DomainException('Rôle inconnu.');
        }
        if ($actor->is($target)) {
            throw new DomainException('Vous ne pouvez pas modifier votre propre rôle.');
        }
        $from = $target->getRoleNames()->first() ?? 'aucun';
        if ($from === $role) {
            return;
        }
        if ($from === 'super-admin' && $this->isLastSuperAdmin($target)) {
            throw new DomainException('Le dernier super-administrateur actif ne peut pas être rétrogradé.');
        }

        DB::transaction(fn () => $target->syncRoles([$role]));
        $this->closeSessions($target);

        activity('security')->causedBy($actor)->performedOn($target)->event('role_changed')
            ->withProperties(['from' => $from, 'to' => $role])->log('Rôle modifié');

        Notification::send(
            User::role('super-admin')->where('is_active', true)->get(),
            new RoleChangedNotification($target->name, $this->roleLabel($from), $this->roleLabel($role), $actor->name),
        );
    }

    public function setActive(User $actor, User $target, bool $active): void
    {
        $this->allow($actor, 'users.disable');
        $this->assertManageable($actor, $target);
        if (! $active && $actor->is($target)) {
            throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
        }
        if (! $active && $this->isLastSuperAdmin($target)) {
            throw new DomainException('Le dernier super-administrateur actif ne peut pas être désactivé.');
        }

        $target->forceFill(['is_active' => $active])->save();
        if (! $active) {
            $this->closeSessions($target);
        }
        activity('security')->causedBy($actor)->performedOn($target)->event($active ? 'enabled' : 'disabled')
            ->log($active ? 'Compte réactivé' : 'Compte désactivé');
    }

    public function delete(User $actor, User $target): void
    {
        $this->allow($actor, 'users.delete');
        if ($actor->is($target)) {
            throw new DomainException('Vous ne pouvez pas supprimer votre propre compte.');
        }
        if ($this->isLastSuperAdmin($target)) {
            throw new DomainException('Le dernier super-administrateur actif ne peut pas être supprimé.');
        }

        $this->closeSessions($target);
        $target->forceFill(['is_active' => false])->save();
        $target->delete();
        activity('security')->causedBy($actor)->performedOn($target)->event('deleted')->log('Compte supprimé (restaurable)');
    }

    public function restore(User $actor, User $target): void
    {
        $this->allow($actor, 'users.delete');
        $target->restore();
        activity('security')->causedBy($actor)->performedOn($target)->event('restored')->log('Compte restauré (désactivé)');
    }

    public function resetTwoFactor(User $actor, User $target): void
    {
        $this->allow($actor, 'users.reset_2fa');
        app(ResetTwoFactor::class)->handle($target, $actor);
    }

    public function isLastSuperAdmin(User $user): bool
    {
        if (! $user->hasRole('super-admin') || ! $user->is_active) {
            return false;
        }

        return User::role('super-admin')->where('is_active', true)->whereKeyNot($user->getKey())->doesntExist();
    }

    public function roleLabel(string $role): string
    {
        return self::ROLE_LABELS[$role] ?? $role;
    }

    private function allow(User $actor, string $permission): void
    {
        if (! $actor->is_active || ! $actor->can($permission)) {
            abort(403);
        }
    }

    /** Un administrateur ne gère pas un compte « super-administrateur » ; personne ne gère les comptes membres ici. */
    private function assertManageable(User $actor, User $target): void
    {
        if ($target->hasRole('super-admin') && ! $actor->hasRole('super-admin')) {
            abort(403);
        }
    }

    private function closeSessions(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
    }
}
