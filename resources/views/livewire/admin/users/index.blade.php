<div>
    <p class="mb-5 max-w-[68ch] text-muted">Comptes de l'équipe d'administration. Chaque personne reçoit une invitation, crée son mot de passe et configure la double authentification (obligatoire).</p>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div role="tablist" aria-label="Utilisateurs et invitations" class="tabs">
            <button type="button" role="tab" id="tab-users" aria-selected="{{ $tab === 'users' ? 'true' : 'false' }}" aria-controls="panel-users" wire:click="$set('tab', 'users')">Utilisateurs</button>
            <button type="button" role="tab" id="tab-invitations" aria-selected="{{ $tab === 'invitations' ? 'true' : 'false' }}" aria-controls="panel-invitations" wire:click="$set('tab', 'invitations')">Invitations <span class="badge badge-neutral">{{ $invitations->filter(fn ($i) => $i->isUsable())->count() }}</span></button>
        </div>
        @can('create', App\Models\User::class)
            <button type="button" class="btn btn-violet" wire:click="openInvite">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
                Inviter un utilisateur
            </button>
        @endcan
    </div>

    @if ($tab === 'users')
        <section id="panel-users" role="tabpanel" aria-labelledby="tab-users">
            <form class="mb-4 grid gap-3 sm:grid-cols-[1fr_auto_auto]" role="search" aria-label="Filtrer les utilisateurs" wire:submit.prevent>
                <div>
                    <label class="field-label" for="u-search">Rechercher</label>
                    <input id="u-search" class="field-input" type="search" placeholder="Nom ou e-mail" wire:model.live.debounce.300ms="search" autocomplete="off">
                </div>
                <div>
                    <label class="field-label" for="u-role">Rôle</label>
                    <select id="u-role" class="field-input" wire:model.live="roleFilter">
                        <option value="">Tous les rôles</option>
                        @foreach ($roles as $name => $label)<option value="{{ $name }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="u-status">Statut</label>
                    <select id="u-status" class="field-input" wire:model.live="status">
                        <option value="all">Tous</option>
                        <option value="active">Actifs</option>
                        <option value="inactive">Désactivés</option>
                        @can('users.delete')<option value="trashed">Corbeille</option>@endcan
                    </select>
                </div>
            </form>

            <div class="card !p-0 overflow-hidden" wire:loading.class="opacity-60">
                @if ($users->isEmpty())
                    <p class="p-8 text-center text-muted">Aucun utilisateur ne correspond à ces critères.</p>
                @else
                    <table class="tbl">
                        <caption class="sr-only">Liste des utilisateurs de l'administration</caption>
                        <thead>
                            <tr><th scope="col">Utilisateur</th><th scope="col">Rôle</th><th scope="col">Double auth.</th><th scope="col">Dernière connexion</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                        </thead>
                        <tbody>
                        @foreach ($users as $u)
                            @php($role = $u->getRoleNames()->first())
                            <tr wire:key="user-{{ $u->id }}">
                                <td data-label="Utilisateur"><div class="min-w-0 break-words text-right min-[1100px]:text-left"><strong>{{ $u->name }}</strong><br><span class="text-sm text-muted">{{ $u->email }}</span></div></td>
                                <td data-label="Rôle">{{ $role ? $admin->roleLabel($role) : '—' }}</td>
                                <td data-label="Double auth."><span class="badge {{ $u->hasTwoFactorEnabled() ? 'badge-ok' : 'badge-warn' }}">{{ $u->hasTwoFactorEnabled() ? 'Activée' : 'À configurer' }}</span></td>
                                <td data-label="Dernière connexion">{{ $u->last_login_at ? $u->last_login_at->timezone(config('app.timezone'))->translatedFormat('d/m/Y H\hi') : 'Jamais' }}</td>
                                <td data-label="Statut">
                                    @if ($u->trashed())<span class="badge badge-danger">Supprimé</span>
                                    @elseif ($u->is_active)<span class="badge badge-ok">Actif</span>
                                    @else<span class="badge badge-neutral">Désactivé</span>@endif
                                </td>
                                <td data-label="Actions">
                                    <div class="row-actions">
                                        @if ($u->trashed())
                                            @can('delete', $u)<button type="button" class="btn btn-sm btn-line" wire:click="restoreUser({{ $u->id }})">Restaurer<span class="sr-only"> {{ $u->name }}</span></button>@endcan
                                        @else
                                            @can('update', $u)<button type="button" class="btn btn-sm btn-line" wire:click="openEdit({{ $u->id }})">Modifier<span class="sr-only"> {{ $u->name }}</span></button>@endcan
                                            @if (auth()->user()->can('users.disable') && ! auth()->user()->is($u) && (auth()->user()->hasRole('super-admin') || ! $u->hasRole('super-admin')))
                                                <button type="button" class="btn btn-sm btn-line" wire:click="toggleActive({{ $u->id }})">{{ $u->is_active ? 'Désactiver' : 'Réactiver' }}<span class="sr-only"> {{ $u->name }}</span></button>
                                            @endif
                                            @can('users.reset_2fa')
                                                <button type="button" class="btn btn-sm btn-line" data-confirm data-call="resetTwoFactor" data-args="[{{ $u->id }}]" data-confirm-level="4"
                                                    data-confirm-title="Réinitialiser la double authentification de {{ $u->name }} ?"
                                                    data-confirm-text="La personne sera déconnectée, prévenue par e-mail, et devra configurer à nouveau son application d'authentification."
                                                    data-confirm-button="Réinitialiser" data-confirm-phrase="REINITIALISER">Réinit. 2FA<span class="sr-only"> de {{ $u->name }}</span></button>
                                            @endcan
                                            @if (auth()->user()->can('users.delete') && ! auth()->user()->is($u))
                                                <button type="button" class="btn btn-sm btn-red" data-confirm data-call="deleteUser" data-args="[{{ $u->id }}]" data-confirm-level="3"
                                                    data-confirm-title="Supprimer le compte de {{ $u->name }} ?"
                                                    data-confirm-text="Le compte sera fermé immédiatement et ne pourra plus se connecter. Vous pourrez le restaurer depuis la corbeille."
                                                    data-confirm-button="Supprimer le compte" data-confirm-phrase="SUPPRIMER">Supprimer<span class="sr-only"> {{ $u->name }}</span></button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
            <x-admin.pager :paginator="$users" />
        </section>
    @else
        <section id="panel-invitations" role="tabpanel" aria-labelledby="tab-invitations">
            <div class="card !p-0 overflow-hidden">
                @if ($invitations->isEmpty())
                    <p class="p-8 text-center text-muted">Aucune invitation pour le moment.</p>
                @else
                    <table class="tbl">
                        <caption class="sr-only">Invitations envoyées</caption>
                        <thead><tr><th scope="col">Personne invitée</th><th scope="col">Rôle</th><th scope="col">Invitée par</th><th scope="col">Expire le</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                        @foreach ($invitations as $i)
                            <tr wire:key="inv-{{ $i->id }}">
                                <td data-label="Personne invitée"><div class="min-w-0 break-words text-right min-[1100px]:text-left"><strong>{{ $i->name }}</strong><br><span class="text-sm text-muted">{{ $i->email }}</span></div></td>
                                <td data-label="Rôle">{{ $admin->roleLabel($i->role) }}</td>
                                <td data-label="Invitée par">{{ $i->inviter?->name ?? '—' }}</td>
                                <td data-label="Expire le">{{ $i->expires_at->timezone(config('app.timezone'))->translatedFormat('d/m/Y H\hi') }}</td>
                                <td data-label="Statut"><span class="badge {{ $i->status() === 'en attente' ? 'badge-info' : ($i->status() === 'acceptée' ? 'badge-ok' : 'badge-neutral') }}">{{ ucfirst($i->status()) }}</span></td>
                                <td data-label="Actions">
                                    @can('users.create')
                                        @if ($i->accepted_at === null)
                                            <div class="row-actions">
                                                <button type="button" class="btn btn-sm btn-line" wire:click="resendInvitation({{ $i->id }})">Renvoyer<span class="sr-only"> à {{ $i->name }}</span></button>
                                                @if ($i->isUsable())<button type="button" class="btn btn-sm btn-line" wire:click="revokeInvitation({{ $i->id }})">Révoquer<span class="sr-only"> l'invitation de {{ $i->name }}</span></button>@endif
                                            </div>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>
    @endif

    <x-admin.modal name="user-invite" title="Inviter un utilisateur">
        <form wire:submit="sendInvitation" id="invite-form" novalidate>
            <x-admin.input name="invite.name" label="Nom complet" autocomplete="name" wire:model="invite.name" data-autofocus />
            <x-admin.input name="invite.email" label="Adresse e-mail" type="email" autocomplete="off" inputmode="email" wire:model="invite.email" help="Le lien d'invitation est envoyé à cette adresse." />
            <div class="mb-4">
                <label class="field-label" for="invite-role">Rôle <span class="font-normal text-muted">(obligatoire)</span></label>
                <select id="invite-role" class="field-input" wire:model="invite.role" @error('invite.role') aria-invalid="true" @enderror>
                    @foreach ($assignable as $name)<option value="{{ $name }}">{{ $roles[$name] ?? $name }}</option>@endforeach
                </select>
                @error('invite.role')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                @unless ($canRoleAssign)<p class="field-help">Les rôles Administrateur et Super administrateur sont réservés aux super-administrateurs.</p>@endunless
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            <button type="submit" form="invite-form" class="btn btn-violet" wire:loading.attr="disabled" wire:target="sendInvitation">Envoyer l'invitation</button>
        </x-slot:footer>
    </x-admin.modal>

    <x-admin.modal name="user-edit" title="Modifier l'utilisateur">
        <form wire:submit="saveEdit" id="edit-form" novalidate>
            <x-admin.input name="edit.name" label="Nom complet" autocomplete="name" wire:model="edit.name" data-autofocus />
            <div class="mb-4">
                <label class="field-label" for="edit-role">Rôle <span class="font-normal text-muted">(obligatoire)</span></label>
                <select id="edit-role" class="field-input" wire:model="edit.role" @disabled(! $canRoleAssign) @error('edit.role') aria-invalid="true" @enderror>
                    @foreach ($roles as $name => $label)<option value="{{ $name }}">{{ $label }}</option>@endforeach
                </select>
                @error('edit.role')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                <p class="field-help">@if ($canRoleAssign) Changer de rôle demande la confirmation de votre mot de passe, prévient les super-administrateurs et ferme les sessions de la personne. @else Seul un super-administrateur peut changer un rôle. @endif</p>
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            <button type="submit" form="edit-form" class="btn btn-violet" wire:loading.attr="disabled" wire:target="saveEdit">Enregistrer</button>
        </x-slot:footer>
    </x-admin.modal>
</div>
