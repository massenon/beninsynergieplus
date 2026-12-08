<x-layouts.admin title="Double authentification">
    <div class="card max-w-xl">
        @if ($enabled && ! count($recoveryCodes))
            <p class="alert-box alert-success mb-4" role="status">La double authentification est activée sur votre compte.</p>
            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mb-3">@csrf
                <button class="btn btn-line" type="submit">Régénérer les codes de récupération</button>
            </form>
        @elseif ($enabled)
            <p class="alert-box alert-success mb-4" role="status">Double authentification activée. Conservez ces codes de récupération dans un endroit sûr : ils ne seront plus affichés.</p>
            <ul class="mb-4 grid grid-cols-2 gap-2 font-mono text-sm">
                @foreach ($recoveryCodes as $code)<li class="rounded-xl bg-soft px-3 py-2">{{ $code }}</li>@endforeach
            </ul>
            <a class="btn btn-violet" href="{{ route('admin.dashboard') }}" wire:navigate>Continuer vers le tableau de bord</a>
        @elseif ($pending)
            <p class="mb-3 text-sm">1. Scannez ce QR code avec votre application d’authentification (ou saisissez la clé), puis 2. saisissez le code à 6 chiffres affiché.</p>
            <div class="mb-3 w-48 rounded-xl bg-white p-2 ring-1 ring-ink/10" role="img" aria-label="QR code de configuration">{!! $qrSvg !!}</div>
            <p class="mb-4 text-sm">Clé de configuration : <code class="rounded bg-soft px-2 py-1 font-mono">{{ $setupKey }}</code></p>
            <form method="POST" action="{{ route('two-factor.confirm') }}" novalidate data-once>@csrf
                <x-admin.field name="code" label="Code de vérification" autocomplete="one-time-code" inputmode="numeric" />
                <button class="btn btn-violet" type="submit">Activer</button>
            </form>
        @else
            <p class="alert-box alert-info mb-4" role="status">La double authentification est obligatoire pour accéder à l’administration.</p>
            <form method="POST" action="{{ route('two-factor.enable') }}" data-once>@csrf
                <button class="btn btn-violet" type="submit">Configurer la double authentification</button>
            </form>
        @endif
    </div>
</x-layouts.admin>
