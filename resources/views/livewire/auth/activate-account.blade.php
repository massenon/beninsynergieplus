<div>
    <p class="mb-4 text-sm font-semibold text-muted" id="step-label" aria-live="polite">Étape {{ $step }} sur 3 : {{ ['', 'Votre invitation', 'Votre mot de passe', 'Vérification'][$step] }}</p>
    <ol class="steps mb-5" aria-label="Étapes de l'activation">
        @foreach (['Invitation', 'Mot de passe', 'Vérification'] as $i => $label)
            <li @if ($step === $i + 1) aria-current="step" @endif class="{{ $step > $i + 1 ? 'is-done' : '' }}"><span class="steps__n" aria-hidden="true">{{ $i + 1 }}</span> {{ $label }}</li>
        @endforeach
    </ol>

    <form wire:submit="{{ $step === 3 ? 'activate' : 'next' }}" novalidate>
        @if ($step === 1)
            <h2 class="mb-3 text-lg font-extrabold" tabindex="-1" data-step-title>Votre invitation</h2>
            <p class="mb-4 text-sm text-muted">Vous êtes invité·e à rejoindre l'administration de BESYP avec le rôle <strong>{{ $roleLabel }}</strong>.</p>
            <p class="mb-4 text-sm"><span class="field-label !mb-0">Adresse e-mail</span>{{ $invitation->email }}</p>
            <x-admin.input name="name" label="Votre nom complet" autocomplete="name" wire:model="name" />
        @elseif ($step === 2)
            <h2 class="mb-3 text-lg font-extrabold" tabindex="-1" data-step-title>Choisissez votre mot de passe</h2>
            <p class="mb-4 text-sm text-muted">12 caractères minimum, avec majuscules, minuscules et chiffres. Évitez votre nom et votre adresse e-mail.</p>
            <x-admin.input name="password" label="Mot de passe" type="password" autocomplete="new-password" wire:model="password" />
            <x-admin.input name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" wire:model="password_confirmation" />
        @else
            <h2 class="mb-3 text-lg font-extrabold" tabindex="-1" data-step-title>Vérifiez et créez votre compte</h2>
            <dl class="mb-4 grid gap-2 text-sm">
                <div><dt class="font-bold">Nom</dt><dd>{{ $name }}</dd></div>
                <div><dt class="font-bold">Adresse e-mail</dt><dd>{{ $invitation->email }}</dd></div>
                <div><dt class="font-bold">Rôle</dt><dd>{{ $roleLabel }}</dd></div>
                <div><dt class="font-bold">Mot de passe</dt><dd>Défini ({{ mb_strlen($password) }} caractères)</dd></div>
            </dl>
            @error('password')<p class="field-error mb-3" role="alert">{{ $message }}</p>@enderror
            <p class="mb-4 text-sm text-muted">Après la création, vous vous connecterez puis configurerez la double authentification, obligatoire.</p>
        @endif

        <div class="mt-2 flex flex-wrap gap-3">
            @if ($step > 1)<button type="button" class="btn btn-line" wire:click="previous">Précédent</button>@endif
            <button type="submit" class="btn btn-violet" wire:loading.attr="disabled">{{ $step === 3 ? 'Créer mon compte' : 'Suivant' }}</button>
        </div>
    </form>
</div>
