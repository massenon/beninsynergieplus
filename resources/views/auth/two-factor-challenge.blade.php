<x-layouts.auth title="Vérification en deux étapes" heading="Vérification en deux étapes">
    @php($useRecovery = $errors->has('recovery_code') || request()->boolean('recovery'))
    <form method="POST" action="{{ route('two-factor.login.store') }}" novalidate data-once>
        @csrf
        @if (! $useRecovery)
            <p class="mb-4 text-sm text-muted">Saisissez le code à 6 chiffres de votre application d’authentification.</p>
            <x-admin.field name="code" label="Code de vérification" autocomplete="one-time-code" inputmode="numeric" />
        @else
            <p class="mb-4 text-sm text-muted">Saisissez l’un de vos codes de récupération (chacun ne sert qu’une fois).</p>
            <x-admin.field name="recovery_code" label="Code de récupération" autocomplete="one-time-code" />
        @endif
        <button type="submit" class="btn btn-violet w-full">Valider</button>
    </form>
    <p class="mt-4 text-center text-sm">
        @if (! $useRecovery)
            <a class="font-semibold text-indigo underline" href="{{ route('two-factor.login') }}?recovery=1">Utiliser un code de récupération</a>
        @else
            <a class="font-semibold text-indigo underline" href="{{ route('two-factor.login') }}">Utiliser mon application</a>
        @endif
    </p>
</x-layouts.auth>
