<x-layouts.auth title="Connexion" heading="Connexion à l’administration">
    @if (session('status'))<p class="alert-box alert-info mb-4" role="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('login.store') }}" novalidate data-once>
        @csrf
        <x-admin.field name="email" label="Adresse e-mail" type="email" autocomplete="username" inputmode="email" />
        <x-admin.field name="password" label="Mot de passe" type="password" autocomplete="current-password" />
        <label class="mb-5 flex items-center gap-3 text-sm font-semibold">
            <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded border-2 border-ink/40">
            Se souvenir de moi ({{ config('besyp.remember_days') }} jours sur cet appareil)
        </label>
        <button type="submit" class="btn btn-violet w-full">Se connecter</button>
        <p class="mt-4 text-center text-sm"><a class="font-semibold text-indigo underline" href="{{ route('password.request') }}">Mot de passe oublié ?</a></p>
    </form>
</x-layouts.auth>
