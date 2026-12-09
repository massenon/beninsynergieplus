<x-layouts.admin title="Tableau de bord">
    <p class="mb-6 max-w-[68ch] text-muted">Bonjour {{ strtok(auth()->user()->name, ' ') }}, nous sommes le {{ now()->timezone(config('app.timezone'))->translatedFormat('l j F Y') }}. Voici ce qui demande votre attention.</p>

    @if ($singleSuperAdmin)
        <p class="alert-box alert-warn mb-6 max-w-3xl" role="status">Un seul super-administrateur actif : il est recommandé d’en avoir au moins deux pour ne jamais perdre l’accès. <a class="underline" href="{{ route('admin.users.index') }}" wire:navigate>Gérer les utilisateurs</a></p>
    @endif

    @if ($kpis !== [])
        <section aria-labelledby="kpi-h" class="mb-8">
            <h2 id="kpi-h" class="mb-3 text-lg font-extrabold">En un coup d’œil</h2>
            <ul class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($kpis as $k)
                    <li class="card !p-0"><a class="block h-full p-4 hover:bg-soft" href="{{ $k['url'] }}" wire:navigate>
                        <span class="block text-sm text-muted">{{ $k['label'] }}</span>
                        <span class="block text-3xl font-extrabold">{{ $k['value'] }}</span>
                        @if ($k['hint'] !== '')<span class="block text-sm text-muted">{{ $k['hint'] }}</span>@endif
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($queue !== [])
        <section aria-labelledby="queue-h" class="mb-8">
            <h2 id="queue-h" class="mb-3 text-lg font-extrabold">À traiter en priorité</h2>
            <ul class="card !p-0 divide-y divide-ink/10">
                @foreach ($queue as $q)
                    <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <span><strong>{{ $q['type'] }}</strong> <span class="text-muted">{{ $q['reference'] }}</span></span>
                        <span class="flex items-center gap-3"><span class="badge {{ $q['late'] ? 'badge-danger' : 'badge-neutral' }}">{{ $q['days'] }} jour{{ $q['days'] > 1 ? 's' : '' }}{{ $q['late'] ? ' : en retard' : '' }}</span><a class="btn btn-sm btn-line" href="{{ $q['url'] }}" wire:navigate>Ouvrir<span class="sr-only"> : {{ $q['type'] }} {{ $q['reference'] }}</span></a></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($weekly)
        @php($max = max(1, max(array_column($weekly['weeks'], 'total'))))
        <section aria-labelledby="weekly-h" class="mb-8">
            <h2 id="weekly-h" class="mb-3 text-lg font-extrabold">Demandes reçues par semaine</h2>
            <div class="card">
                <svg viewBox="0 0 360 90" role="img" aria-label="{{ $weekly['summary'] }}" class="h-28 w-full max-w-2xl" focusable="false">
                    @foreach ($weekly['weeks'] as $i => $w)
                        @php($h = (int) round(($w['total'] / $max) * 70))
                        <rect x="{{ 4 + $i * 29.5 }}" y="{{ 80 - $h }}" width="22" height="{{ max($h, 1) }}" rx="3" fill="#5b3fd0"/>
                    @endforeach
                    <line x1="0" y1="80.5" x2="360" y2="80.5" stroke="#9a96ad" stroke-width="1"/>
                </svg>
                <p class="mt-2 text-sm">{{ $weekly['summary'] }}</p>
                <details class="mt-2 text-sm"><summary class="cursor-pointer font-bold">Voir le tableau des valeurs</summary>
                    <table class="tbl mt-2"><caption class="sr-only">Demandes par semaine</caption><thead><tr><th scope="col">Semaine</th><th scope="col" class="text-right">Demandes</th></tr></thead>
                        <tbody>@foreach ($weekly['weeks'] as $w)<tr><th scope="row">{{ $w['label'] }}</th><td class="text-right">{{ $w['total'] }}</td></tr>@endforeach</tbody></table></details>
            </div>
        </section>
    @endif

    @if ($deadlines)
        <section aria-labelledby="dl-h" class="mb-8">
            <h2 id="dl-h" class="mb-3 text-lg font-extrabold">Échéances de conformité</h2>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card"><dt class="text-sm text-muted">Droits des personnes sous 30 jours</dt><dd class="text-2xl font-extrabold"><a class="underline" href="{{ route('admin.privacy.requests', ['f' => ['due' => '1']]) }}" wire:navigate>{{ $deadlines['rights_due'] }}</a></dd></div>
                <div class="card"><dt class="text-sm text-muted">Demandes de droits en retard</dt><dd class="text-2xl font-extrabold {{ $deadlines['rights_late'] > 0 ? 'text-[#8a1508]' : '' }}">{{ $deadlines['rights_late'] }}</dd></div>
                <div class="card"><dt class="text-sm text-muted">Purges échues</dt><dd class="text-2xl font-extrabold"><a class="underline" href="{{ route('admin.privacy.retention') }}" wire:navigate>{{ $deadlines['purge_due'] }}</a></dd></div>
                <div class="card"><dt class="text-sm text-muted">Purges à venir (30 j)</dt><dd class="text-2xl font-extrabold">{{ $deadlines['purge_upcoming'] }}</dd></div>
            </dl>
        </section>
    @endif

    @if ($health)
        <section aria-labelledby="health-h" class="mb-8">
            <h2 id="health-h" class="mb-3 text-lg font-extrabold">Santé du site</h2>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="card"><dt class="text-sm text-muted">File de tâches</dt><dd class="font-extrabold">{{ $health['queue_pending'] }} en attente, {{ $health['queue_failed'] }} échouée(s)</dd></div>
                <div class="card"><dt class="text-sm text-muted">Planificateur</dt><dd class="font-extrabold">{{ $health['heartbeat'] ? $health['heartbeat']->format('d/m/Y H:i') : 'jamais exécuté' }}</dd></div>
                <div class="card"><dt class="text-sm text-muted">Version</dt><dd class="font-extrabold">v{{ $health['version'] }}</dd></div>
                <div class="card"><dt class="text-sm text-muted">Disque libre</dt><dd class="font-extrabold">{{ $health['free_gb'] === null ? 'inconnu' : $health['free_gb'].' Go' }}</dd></div>
            </dl>
            <p class="mt-2"><a class="font-bold text-indigo underline" href="{{ route('admin.health') }}" wire:navigate>Santé et maintenance</a></p>
        </section>
    @endif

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
        <p class="field-help mt-3">Chiffres officiels validés : 50 associations, création du réseau en 2010. Valeurs éditables dans Paramètres.</p>
    </section>

    @if ($counts)
        <section aria-labelledby="content-h" class="mb-8">
            <h2 id="content-h" class="mb-3 text-lg font-extrabold">Contenus</h2>
            <dl class="grid gap-4 sm:grid-cols-3">
                @foreach ([['Pages', 'pages', 'admin.pages.index'], ['Articles', 'articles', 'admin.articles.index'], ['Événements', 'events', 'admin.events.index']] as [$label, $k, $route])
                    <div class="card">
                        <dt class="font-bold"><a class="underline" href="{{ route($route) }}" wire:navigate>{{ $label }}</a></dt>
                        <dd class="mt-2 flex flex-wrap gap-2 text-sm">
                            <span class="badge badge-ok">{{ $counts[$k]['published'] }} publié(s)</span>
                            <span class="badge badge-warn">{{ $counts[$k]['draft'] }} brouillon(s)</span>
                            <span class="badge badge-info">{{ $counts[$k]['scheduled'] }} programmé(s)</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="unpub-h" class="mb-8">
            <h2 id="unpub-h" class="mb-3 text-lg font-extrabold">Modifications non publiées</h2>
            @if ($unpublished === [])
                <p class="card text-muted">Tout est en ligne : aucun brouillon ni publication programmée.</p>
            @else
                <ul class="card !p-0 divide-y divide-ink/10">
                    @foreach ($unpublished as $u)
                        <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                            <span><strong>{{ $u['title'] }}</strong> <span class="text-sm text-muted">· {{ $u['type'] }}</span></span>
                            <span class="flex items-center gap-3"><span class="badge {{ $u['status'] === 'scheduled' ? 'badge-info' : 'badge-warn' }}">{{ $u['status'] === 'scheduled' ? 'Programmé le '.$u['at'] : 'Brouillon' }}</span><a class="btn btn-sm btn-line" href="{{ $u['url'] }}" wire:navigate>Ouvrir<span class="sr-only"> : {{ $u['title'] }}</span></a></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="quality-h" class="mb-8">
            <h2 id="quality-h" class="mb-3 text-lg font-extrabold">Qualité du contenu</h2>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Médias sans texte alternatif ou titre', $quality['media_missing_alt'], route('admin.media.index', ['f' => ['ready' => 'no']])],
                    ['Médias dont la licence est à vérifier', $quality['media_to_check'], route('admin.media.index', ['f' => ['license' => 'to_check']])],
                    ['Pages publiées sans description SEO', $quality['pages_no_description'], route('admin.seo.index')],
                    ['Articles publiés sans description SEO', $quality['articles_no_description'], route('admin.seo.index', ['onglet' => 'articles'])],
                    ['Événements publiés sans image de carte', $quality['events_no_image'], route('admin.events.index')],
                ] as [$label, $n, $href])
                    <div class="card">
                        <dt class="text-sm text-muted">{{ $label }}</dt>
                        <dd class="flex items-center justify-between gap-3"><span class="text-3xl font-extrabold">{{ $n }}</span><a class="btn btn-sm btn-line" href="{{ $href }}" wire:navigate>Voir<span class="sr-only"> : {{ $label }}</span></a></dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($recent->isNotEmpty())
        <section aria-labelledby="recent-h" class="mb-8">
            <h2 id="recent-h" class="mb-3 text-lg font-extrabold">Dernières actions</h2>
            <ul class="card !p-0 divide-y divide-ink/10">
                @foreach ($recent as $a)
                    <li class="flex flex-wrap justify-between gap-2 p-4 text-sm"><span>{{ $a->description }}</span><span class="text-muted">{{ $a->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span></li>
                @endforeach
            </ul>
            <p class="mt-2"><a class="font-bold text-indigo underline" href="{{ route('admin.activity.index') }}" wire:navigate>Voir tout le journal</a></p>
        </section>
    @endif

    <section aria-labelledby="role-h" class="card max-w-xl">
        <h2 id="role-h" class="mb-2 text-lg font-extrabold">Votre compte</h2>
        <p class="text-sm">Rôle : <strong>{{ auth()->user()->getRoleNames()->join(', ') }}</strong></p>
        <p class="text-sm">Double authentification : <strong>{{ auth()->user()->hasTwoFactorEnabled() ? 'activée' : 'non configurée' }}</strong></p>
    </section>
</x-layouts.admin>
