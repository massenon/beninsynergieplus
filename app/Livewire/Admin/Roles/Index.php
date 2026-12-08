<?php

namespace App\Livewire\Admin\Roles;

use App\Services\UserAdministration;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

/**
 * Rôles et matrice des permissions, en LECTURE SEULE : la matrice est verrouillée par le seeder et par un test
 * qui la compare à ROLES_ET_PERMISSIONS.md (ADR-11). Le changement de rôle d'une personne se fait dans Utilisateurs.
 */
#[Layout('components.layouts.admin', ['title' => 'Rôles et permissions'])]
class Index extends Component
{
    public function mount(): void
    {
        Gate::authorize('roles.view');
    }

    public function render(): View
    {
        Gate::authorize('roles.view');

        $roles = Role::query()->whereIn('name', config('besyp.admin_roles'))->withCount(['users', 'permissions'])->with('permissions:id,name')->get()
            ->sortBy(fn (Role $r) => array_search($r->name, config('besyp.admin_roles'), true))->values();

        $modules = [];
        foreach ($roles->flatMap->permissions->pluck('name')->unique()->sort() as $permission) {
            [$module, $action] = array_pad(explode('.', $permission, 2), 2, '');
            $modules[$module][] = $permission;
        }
        ksort($modules);

        return view('livewire.admin.roles.index', ['roles' => $roles, 'modules' => $modules, 'labels' => UserAdministration::ROLE_LABELS]);
    }
}
