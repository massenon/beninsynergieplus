<x-layouts.auth title="Confirmation du mot de passe" heading="Confirmez votre mot de passe">
    <p class="mb-4 text-sm text-muted">Cette action est sensible : saisissez votre mot de passe pour continuer.</p>
    <form method="POST" action="{{ route('password.confirm.store') }}" novalidate data-once>
        @csrf
        <x-admin.field name="password" label="Mot de passe" type="password" autocomplete="current-password" />
        <button type="submit" class="btn btn-violet w-full">Confirmer</button>
    </form>
</x-layouts.auth>
