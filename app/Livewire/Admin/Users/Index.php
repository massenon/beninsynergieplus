<?php

namespace App\Livewire\Admin\Users;

use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\WithToasts;
use App\Livewire\Forms\EditUserForm;
use App\Livewire\Forms\InviteUserForm;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\UserAdministration;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Utilisateurs de l'administration : liste, invitation, modification, désactivation, suppression (restaurable), réinitialisation 2FA. */
#[Layout('components.layouts.admin', ['title' => 'Utilisateurs'])]
class Index extends Component
{
    use ConfirmsPassword, WithPagination, WithToasts;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'role')]
    public string $roleFilter = '';

    #[Url]
    public string $status = 'all'; // all | active | inactive | trashed

    #[Url]
    public string $tab = 'users'; // users | invitations

    public InviteUserForm $invite;

    public EditUserForm $edit;

    #[Locked]
    public ?int $editingId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
        $this->invite->role = 'editor';
    }

    /** @return array<int, string> */
    protected function sensitiveActions(): array
    {
        return ['saveEdit', 'sendInvitation', 'deleteUser', 'resetTwoFactor'];
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'roleFilter', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function openInvite(): void
    {
        Gate::authorize('create', User::class);
        $this->invite->reset();
        $this->invite->role = 'editor';
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'user-invite');
    }

    public function sendInvitation(UserAdministration $admin): void
    {
        Gate::authorize('create', User::class);
        $this->invite->validate();

        // Attribuer un rôle privilégié est sensible : mot de passe récent exigé
        if (! in_array($this->invite->role, UserAdministration::SELF_SERVICE_ROLES, true) && ! $this->requirePassword('sendInvitation')) {
            return;
        }

        try {
            $admin->invite(Auth::user(), $this->invite->name, $this->invite->email, $this->invite->role);
        } catch (DomainException $e) {
            $this->addError('invite.email', $e->getMessage());

            return;
        }

        $this->dispatch('close-modal', name: 'user-invite');
        $this->invite->reset();
        $this->tab = 'invitations';
        $this->success('Invitation envoyée.', 'Le lien est valable '.config('besyp.security.invitation_hours').' heures.');
    }

    public function openEdit(int $id): void
    {
        $target = User::withTrashed()->findOrFail($id);
        Gate::authorize('update', $target);
        $this->editingId = $target->getKey();
        $this->edit->name = $target->name;
        $this->edit->role = $target->getRoleNames()->first() ?? '';
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'user-edit');
    }

    public function saveEdit(UserAdministration $admin): void
    {
        $target = User::findOrFail($this->editingId);
        Gate::authorize('update', $target);
        $this->edit->validate();
        $actor = Auth::user();
        $roleChanged = ($target->getRoleNames()->first() ?? '') !== $this->edit->role;

        if ($roleChanged && ! $this->requirePassword('saveEdit')) {
            return;
        }

        try {
            $admin->rename($actor, $target, $this->edit->name);
            if ($roleChanged) {
                $admin->changeRole($actor, $target, $this->edit->role);
            }
        } catch (DomainException $e) {
            $this->addError('edit.role', $e->getMessage());

            return;
        }

        $this->dispatch('close-modal', name: 'user-edit');
        $this->success('Utilisateur enregistré.');
    }

    public function toggleActive(int $id, UserAdministration $admin): void
    {
        $target = User::findOrFail($id);
        Gate::authorize('update', $target);
        try {
            $admin->setActive(Auth::user(), $target, ! $target->is_active);
        } catch (DomainException $e) {
            $this->failure($e->getMessage());

            return;
        }
        $this->success($target->is_active ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    public function deleteUser(int $id, UserAdministration $admin): void
    {
        $target = User::findOrFail($id);
        Gate::authorize('delete', $target);
        if (! $this->requirePassword('deleteUser', [$id])) {
            return;
        }
        try {
            $admin->delete(Auth::user(), $target);
        } catch (DomainException $e) {
            $this->failure($e->getMessage());

            return;
        }
        $this->success('Compte supprimé.', 'Il peut être restauré depuis la corbeille.');
    }

    public function restoreUser(int $id, UserAdministration $admin): void
    {
        $target = User::onlyTrashed()->findOrFail($id);
        Gate::authorize('delete', $target);
        $admin->restore(Auth::user(), $target);
        $this->success('Compte restauré.', 'Il reste désactivé : réactivez-le si nécessaire.');
    }

    public function resetTwoFactor(int $id, UserAdministration $admin): void
    {
        $target = User::findOrFail($id);
        abort_unless(Auth::user()->can('users.reset_2fa'), 403);
        if (! $this->requirePassword('resetTwoFactor', [$id])) {
            return;
        }
        $admin->resetTwoFactor(Auth::user(), $target);
        $this->success('Double authentification réinitialisée.', 'La personne a été prévenue par e-mail.');
    }

    public function revokeInvitation(int $id, UserAdministration $admin): void
    {
        $admin->revokeInvitation(Auth::user(), UserInvitation::findOrFail($id));
        $this->success('Invitation révoquée.');
    }

    public function resendInvitation(int $id, UserAdministration $admin): void
    {
        try {
            $admin->resendInvitation(Auth::user(), UserInvitation::findOrFail($id));
        } catch (DomainException $e) {
            $this->failure($e->getMessage());

            return;
        }
        $this->success('Invitation renvoyée.');
    }

    public function render(UserAdministration $admin): View
    {
        $query = User::query()->with('roles')->when($this->status === 'trashed', fn ($q) => $q->onlyTrashed())
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($this->roleFilter !== '', fn ($q) => $q->role($this->roleFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($this->search)).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', config('besyp.member_role')))
            ->orderBy('name');

        return view('livewire.admin.users.index', [
            'users' => $query->paginate(15),
            'invitations' => UserInvitation::query()->with('inviter')->latest()->limit(50)->get(),
            'roles' => UserAdministration::ROLE_LABELS,
            'assignable' => $admin->assignableRoles(Auth::user()),
            'canRoleAssign' => Auth::user()->can('roles.assign'),
            'admin' => $admin,
        ]);
    }
}
