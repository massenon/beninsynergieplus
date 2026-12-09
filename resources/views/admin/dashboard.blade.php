<x-layouts.admin title="Tableau de bord">
    <p class="mb-6 max-w-[68ch] text-muted">Bienvenue {{ auth()->user()->name }}. Voici l’état du contenu du site. Les files de travail (adhésions, dons, messages) arrivent à la phase suivante.</p>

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
