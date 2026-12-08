<x-layouts.auth title="Mot de passe oublié" heading="Mot de passe oublié">
    <p class="mb-4 text-sm text-muted">Saisissez votre adresse e-mail. Si un compte existe, vous recevrez un lien valable 60 minutes, utilisable une seule fois.</p>
    @if (session('status'))<p class="alert-box alert-info mb-4" role="status">Si un compte correspond à cette adresse, un e-mail vient d’être envoyé.</p>@endif
    <form method="POST" action="{{ route('password.email') }}" novalidate data-once>
        @csrf
        <x-admin.field name="email" label="Adresse e-mail" type="email" autocomplete="username" inputmode="email" />
        <button type="submit" class="btn btn-violet w-full">Envoyer le lien</button>
        <p class="mt-4 text-center text-sm"><a class="font-semibold text-indigo underline" href="{{ route('login') }}">Retour à la connexion</a></p>
    </form>
</x-layouts.auth>
