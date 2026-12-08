<x-layouts.auth title="Nouveau mot de passe" heading="Choisir un nouveau mot de passe">
    <form method="POST" action="{{ route('password.update') }}" novalidate data-once>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-admin.field name="email" label="Adresse e-mail" type="email" autocomplete="username" inputmode="email" :value="$request->query('email')" />
        <x-admin.field name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password"
            help="12 caractères minimum, avec majuscules, minuscules et chiffres." />
        <x-admin.field name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" />
        <button type="submit" class="btn btn-violet w-full">Enregistrer</button>
    </form>
</x-layouts.auth>
