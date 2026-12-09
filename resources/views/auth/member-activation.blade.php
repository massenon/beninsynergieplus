<x-layouts.auth title="Activer mon compte membre" heading="Choisir mon mot de passe">
    <p class="mb-5 text-sm text-muted">Votre adresse <strong>{{ $account->email }}</strong> sera vérifiée en validant ce formulaire.</p>
    <form method="POST" action="{{ request()->fullUrl() }}" novalidate data-once>
        @csrf
        <x-admin.field name="password" label="Mot de passe" type="password" autocomplete="new-password" help="12 caractères minimum, avec majuscules, minuscules et chiffres." />
        <x-admin.field name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" />
        <button type="submit" class="btn btn-violet w-full">Activer mon compte</button>
    </form>
</x-layouts.auth>
