<div>
    <x-admin.account-tabs current="profile" />
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card" aria-labelledby="profil-h">
            <h2 id="profil-h" class="mb-4 text-lg font-extrabold">Mon profil</h2>
            <form wire:submit="saveName" novalidate>
                <x-admin.input name="name" label="Nom affiché" autocomplete="name" wire:model="name" />
                <p class="mb-4 text-sm"><span class="field-label !mb-0">Adresse e-mail</span>{{ $user->email }}<br><span class="text-muted">L'adresse ne peut être changée que par un super-administrateur.</span></p>
                <p class="mb-4 text-sm"><span class="field-label !mb-0">Rôle</span>{{ $user->getRoleNames()->map(fn ($r) => \App\Services\UserAdministration::ROLE_LABELS[$r] ?? $r)->join(', ') }}</p>
                <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="saveName">Enregistrer</button>
            </form>
        </section>

        <section class="card" aria-labelledby="mdp-h">
            <h2 id="mdp-h" class="mb-1 text-lg font-extrabold">Changer mon mot de passe</h2>
            <p class="mb-4 text-sm text-muted">12 caractères minimum, avec majuscules, minuscules et chiffres. Il doit différer de vos {{ config('besyp.security.password_history') }} derniers mots de passe. Vos autres sessions seront fermées.</p>
            <form wire:submit="changePassword" novalidate>
                <x-admin.input name="current_password" label="Mot de passe actuel" type="password" autocomplete="current-password" wire:model="current_password" />
                <x-admin.input name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" wire:model="password" />
                <x-admin.input name="password_confirmation" label="Confirmer le nouveau mot de passe" type="password" autocomplete="new-password" wire:model="password_confirmation" />
                <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="changePassword">Changer le mot de passe</button>
            </form>
        </section>
    </div>
</div>
