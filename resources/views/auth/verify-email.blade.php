<x-layouts.auth title="Vérification de l’e-mail" heading="Vérifiez votre adresse e-mail">
    <p class="mb-4 text-sm text-muted">Un lien de vérification vous a été envoyé. Cliquez dessus pour continuer.</p>
    @if (session('status') === 'verification-link-sent')<p class="alert-box alert-success mb-4" role="status">Un nouveau lien vient d’être envoyé.</p>@endif
    <form method="POST" action="{{ route('verification.send') }}" class="mb-3">@csrf
        <button type="submit" class="btn btn-violet w-full">Renvoyer le lien</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">@csrf
        <button type="submit" class="btn btn-line w-full">Se déconnecter</button>
    </form>
</x-layouts.auth>
