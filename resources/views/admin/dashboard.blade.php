<x-layouts.admin title="Tableau de bord">
    <p class="mb-6 max-w-[68ch] text-muted">Bienvenue {{ auth()->user()->name }}. Le contenu des modules arrive aux phases 7 et 8 ; le socle (connexion, 2FA, rôles, utilisateurs) est en place.</p>
    <section aria-labelledby="stats-h" class="mb-8">
        <h2 id="stats-h" class="mb-3 text-lg font-extrabold">Chiffres affichés sur le site</h2>
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([['Membres engagés', number_format($stats['members'], 0, ',', "\u{202F}")], ['Associations affiliées', $stats['associations']], ['Années d’actions', $stats['years']], ['Partenaires', $stats['partners']]] as [$label, $value])
                <div class="card">
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd class="text-3xl font-extrabold">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="field-help mt-3">Chiffres officiels validés : 50 associations, création du réseau en 2010. Valeurs éditables (modèle de réglages).</p>
    </section>
    <section aria-labelledby="role-h" class="card max-w-xl">
        <h2 id="role-h" class="mb-2 text-lg font-extrabold">Votre compte</h2>
        <p class="text-sm">Rôle : <strong>{{ auth()->user()->getRoleNames()->join(', ') }}</strong></p>
        <p class="text-sm">Double authentification : <strong>{{ auth()->user()->hasTwoFactorEnabled() ? 'activée' : 'non configurée' }}</strong></p>
    </section>
</x-layouts.admin>
