<div>
    <p class="mb-5 max-w-[68ch] text-muted">Chaque personne a un seul rôle. Les droits ci-dessous sont fixés par l'application et vérifiés par des tests automatiques ; pour changer le rôle d'une personne, ouvrez la page <a class="font-semibold text-indigo underline" href="{{ route('admin.users.index') }}" wire:navigate>Utilisateurs</a>.</p>

    <section aria-labelledby="roles-h" class="mb-8">
        <h2 id="roles-h" class="mb-3 text-lg font-extrabold">Les rôles</h2>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($roles as $role)
                <li class="card">
                    <h3 class="text-base font-extrabold">{{ $labels[$role->name] ?? $role->name }}</h3>
                    <p class="mt-1 text-sm text-muted">{{ $role->users_count }} {{ $role->users_count > 1 ? 'personnes' : 'personne' }} · {{ $role->permissions_count }} droits</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="matrix-h">
        <h2 id="matrix-h" class="mb-3 text-lg font-extrabold">Matrice des droits</h2>
        <p class="mb-3 text-sm text-muted">Une coche signifie que le rôle possède le droit. L'absence de coche signifie que l'action est refusée.</p>
        <div class="card !p-0 overflow-x-auto" tabindex="0" role="region" aria-label="Tableau de la matrice des droits (défilable)">
            <table class="tbl tbl--matrix">
                <caption class="sr-only">Droits accordés à chaque rôle</caption>
                <thead>
                    <tr>
                        <th scope="col">Droit</th>
                        @foreach ($roles as $role)<th scope="col" class="text-center">{{ $labels[$role->name] ?? $role->name }}</th>@endforeach
                    </tr>
                </thead>
                @foreach ($modules as $module => $permissions)
                    <tbody>
                        <tr class="matrix-group"><th scope="rowgroup" colspan="{{ $roles->count() + 1 }}">{{ __('permissions.modules.'.$module) }}</th></tr>
                        @foreach ($permissions as $permission)
                            @php($action = explode('.', $permission, 2)[1] ?? $permission)
                            <tr>
                                <th scope="row" class="font-medium">{{ __('permissions.actions.'.$action) }} <code class="text-xs text-muted">{{ $permission }}</code></th>
                                @foreach ($roles as $role)
                                    <td class="text-center">
                                        @if ($role->permissions->contains('name', $permission))
                                            <svg class="icon mx-auto text-teal" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m5 12 5 5L20 7"/></svg><span class="sr-only">Oui</span>
                                        @else
                                            <span class="text-muted" aria-hidden="true">–</span><span class="sr-only">Non</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </section>
</div>
