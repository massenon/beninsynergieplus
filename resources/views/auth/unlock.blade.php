<x-layouts.auth title="Session verrouillée" heading="Session verrouillée">
    <p class="mb-4 text-sm text-muted">Par sécurité, votre session a été verrouillée après une période d’inactivité. Saisissez votre mot de passe pour reprendre.</p>
    <form method="POST" action="{{ route('screen.unlock.store') }}" novalidate data-once>
        @csrf
        <x-admin.field name="password" label="Mot de passe" type="password" autocomplete="current-password" />
        @if ($needs2fa)
            <x-admin.field name="code" label="Code de vérification (application d’authentification)" autocomplete="one-time-code" inputmode="numeric" :required="false"
                help="Ou saisissez un code de récupération ci-dessous." />
            <x-admin.field name="recovery_code" label="Code de récupération" autocomplete="off" :required="false" />
        @endif
        <button type="submit" class="btn btn-violet w-full">Déverrouiller</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf
        <button type="submit" class="btn btn-line w-full">Se déconnecter</button>
    </form>
</x-layouts.auth>
