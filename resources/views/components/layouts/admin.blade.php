@props(['title', 'heading' => null, 'breadcrumb' => []])
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }} — Administration BESYP</title>
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="theme-color" content="#0B0B14">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icons/favicon-32.png') }}">
<link rel="preload" href="{{ Vite::asset('resources/fonts/Montserrat-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
@vite(['resources/css/admin.css', 'resources/js/admin.js'])
@livewireStyles
</head>
<body data-zone="admin" class="min-h-screen bg-soft font-sans text-ink" data-lock-after="{{ (int) config('besyp.session.admin.lock_after') * 60 }}" data-warn-before="{{ (int) config('besyp.warn_before') }}" data-unlock-url="{{ route('screen.unlock') }}" data-ping-url="{{ route('admin.ping') }}" data-count-url="{{ route('admin.notifications.count') }}" data-login-url="{{ route('login') }}">
<a class="skip-link" href="#contenu">Aller au contenu</a>
@php
    $user = auth()->user();
    $groups = [
        'Pilotage' => [['Tableau de bord', 'admin.dashboard', 'dashboard.view', 'M3 12 12 3l9 9M5 10v10h14V10']],
        'Dons' => [
            ['Fonds de donation', 'admin.donations.index', 'donations.view', 'M12 21s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.6-7 10-7 10z'],
        ],
        'Relations' => [
            ['Demandes d’adhésion', 'admin.applications.index', 'applications.view', 'M16 11a4 4 0 1 0-8 0M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6'],
            ['Membres', 'admin.members.index', 'members.view', 'M16 11a4 4 0 1 0-8 0M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6M18 8h4M20 6v4'],
            ['Messages de contact', 'admin.messages.index', 'messages.view', 'M4 5h16v14H4zM4 7l8 6 8-6'],
            ['Lettre d’information', 'admin.subscribers.index', 'newsletter.view', 'M4 5h16v14H4zM4 7l8 6 8-6'],
        ],
        'Conformité' => [
            ['Pages légales et cookies', 'admin.legal.documents', 'pages.view', 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6zM9 12l2 2 4-4'],
            ['Droits des personnes', 'admin.privacy.requests', 'privacy.view', 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6zM9 12l2 2 4-4'],
        ],
        'Contenu' => [
            ['Pages et sections', 'admin.pages.index', 'pages.view', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6'],
            ['Navigation et pied de page', 'admin.navigation.index', 'content.view', 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1'],
            ['Événements', 'admin.events.index', 'events.view', 'M5 5h14v15H5zM5 10h14M9 3v4M15 3v4'],
            ['Actualités : articles', 'admin.articles.index', 'articles.view', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6'],
            ['Actualités : catégories', 'admin.articles.categories', 'articles.view', 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
            ['Actualités : affiches', 'admin.posters.index', 'content.view', 'M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4M9 9h.01'],
            ['Programmes et actions', 'admin.programs.index', 'content.view', 'M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z'],
            ['Questions fréquentes', 'admin.faq.index', 'content.view', 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
            ['Équipe', 'admin.team.index', 'content.view', 'M16 11a4 4 0 1 0-8 0M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6'],
            ['Partenaires', 'admin.partners.index', 'content.view', 'M16 11a4 4 0 1 0-8 0M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6'],
            ['Témoignages', 'admin.testimonials.index', 'content.view', 'M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z'],
            ['Chiffres affichés', 'admin.stats.index', 'content.view', 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
        ],
        'Médias et référencement' => [
            ['Médiathèque', 'admin.media.index', 'media.view', 'M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4M9 9h.01'],
            ['Textes alternatifs', 'admin.media.alt', 'media.view', 'M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4M9 9h.01'],
            ['Référencement (SEO)', 'admin.seo.index', 'content.view', 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14M21 21l-5-5'],
            ['Redirections', 'admin.redirects.index', 'settings.view', 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1'],
        ],
        'Réglages' => [
            ['Organisation et pied de page', 'admin.settings.site', 'settings.view', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6M19 12l2-1-2-4-2 1-2-1V5h-4v2l-2 1-2-1-2 4 2 1v2l-2 1 2 4 2-1 2 1v2h4v-2l2-1 2 1 2-4-2-1z'],
            ['Chiffres officiels', 'admin.settings.index', 'settings.view', 'M5 4h14v16H5zM8 8h8M8 12h8M8 16h5'],
            ['Formulaires publics', 'admin.settings.forms', 'settings.view', 'M5 4h14v16H5zM8 8h8M8 12h8M8 16h5'],
            ['Réseaux sociaux', 'admin.social.index', 'content.view', 'M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4M9 9h.01'],
        ],
        'Système' => [
            ['Utilisateurs', 'admin.users.index', 'users.view', 'M16 11a4 4 0 1 0-8 0M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6'],
            ['Rôles et droits', 'admin.roles.index', 'roles.view', 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6zM9 12l2 2 4-4'],
            ['Journal d’activité', 'admin.activity.index', 'activity.view', 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
            ['Santé et maintenance', 'admin.health', 'platform.health', 'M3 12h4l2-6 4 12 2-6h6'],
        ],
        'Mon compte' => [
            ['Profil et mot de passe', 'admin.account.profile', null, 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M5 20c0-3 3.1-5 7-5s7 2 7 5'],
            ['Mes sessions', 'admin.account.sessions', null, 'M4 5h16v11H4zM8 20h8M12 16v4'],
            ['Double authentification', 'admin.two-factor.setup', null, 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z'],
        ],
    ];
    $unread = $user->unreadNotifications()->count();
    $latest = $user->notifications()->limit(10)->get();
@endphp
<div class="lg:pl-[264px]">
    <aside id="admin-sidebar" data-open="false" class="on-dark fixed inset-y-0 left-0 z-40 flex w-[264px] flex-col gap-6 overflow-y-auto bg-night p-5 text-white" aria-label="Menu d'administration">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex w-fit rounded-2xl bg-white p-1.5 shadow-soft" aria-label="BESYP, tableau de bord">
            <img src="{{ asset('assets/img/logo-320.webp') }}" width="640" height="346" alt="Logo BESYP" class="h-auto w-[112px]">
        </a>
        <nav aria-label="Navigation de l'administration" class="flex flex-col gap-5">
            @foreach ($groups as $label => $items)
                <div>
                    <p class="mb-1 px-3 text-xs font-bold uppercase tracking-wider text-muted-night">{{ $label }}</p>
                    <ul class="flex flex-col gap-1">
                        @foreach ($items as [$text, $routeName, $permission, $path])
                            @if (! $permission || $user->can($permission))
                                <li><a class="nav-item" href="{{ route($routeName) }}" wire:navigate @if (request()->routeIs($routeName)) aria-current="page" @endif>
                                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="{{ $path }}"/></svg>{{ $text }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <p class="mt-auto px-3 text-xs text-muted-night">BESYP · administration · v{{ config('besyp.version', '0.1.0') }}</p>
    </aside>
    <div id="admin-scrim" hidden class="fixed inset-0 z-30 bg-night/60 lg:hidden"></div>

    <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-ink/10 bg-white px-4 sm:px-6">
        <button id="admin-burger" type="button" class="inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-ink/30 lg:hidden" aria-expanded="false" aria-controls="admin-sidebar">
            <span class="sr-only">Menu</span>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <p class="hidden text-sm font-semibold text-muted lg:block">Administration BESYP</p>
        <div class="relative ml-auto flex items-center gap-2">
            <div class="relative">
                <button type="button" id="bell-btn" data-bell-toggle aria-expanded="false" aria-controls="bell-panel" class="relative inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-ink/20">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 17V11a6 6 0 1 1 12 0v6l1.5 2h-15zM10 21h4"/></svg>
                    <span class="sr-only" id="bell-label" data-bell-label>{{ $unread }} {{ $unread > 1 ? 'notifications non lues' : 'notification non lue' }}</span>
                    <span class="bell-count" data-bell-count aria-hidden="true" @if ($unread === 0) hidden @endif>{{ $unread > 99 ? '99+' : $unread }}</span>
                </button>
                <div id="bell-panel" hidden class="bell-panel">
                    <div class="flex items-center justify-between gap-2 px-3 py-2">
                        <h2 class="text-sm font-extrabold">Notifications</h2>
                        @if ($unread > 0)<form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf<button type="submit" class="text-xs font-bold text-indigo underline">Tout marquer comme lu</button></form>@endif
                    </div>
                    <ul>
                        @forelse ($latest as $n)
                            <li class="border-t border-ink/10 px-3 py-2 text-sm {{ $n->read_at ? '' : 'bg-soft' }}">
                                <p class="font-bold">{{ $n->data['title'] ?? 'Notification' }} @unless ($n->read_at)<span class="badge badge-info">Non lu</span>@endunless</p>
                                <p class="text-muted">{{ $n->data['body'] ?? '' }}</p>
                            </li>
                        @empty
                            <li class="border-t border-ink/10 px-3 py-4 text-center text-sm text-muted">Vous êtes à jour.</li>
                        @endforelse
                    </ul>
                    <a class="block border-t border-ink/10 px-3 py-3 text-center text-sm font-bold text-indigo underline" href="{{ route('admin.notifications.index') }}" wire:navigate>Voir tout</a>
                </div>
            </div>
            <button type="button" data-user-menu-toggle aria-label="Menu du compte de {{ $user->name }}" aria-expanded="false" aria-controls="user-menu" class="inline-flex min-h-12 items-center gap-2 rounded-full border-2 border-ink/20 px-4 text-sm font-bold">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-violet text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="hidden sm:inline">{{ $user->name }}</span>
            </button>
            <div id="user-menu" hidden class="absolute right-0 mt-2 w-64 rounded-2xl bg-white p-2 shadow-soft ring-1 ring-ink/10">
                <p class="px-3 py-2 text-xs text-muted">{{ $user->email }}</p>
                <a class="nav-item !text-ink hover:!bg-soft" href="{{ route('admin.account.profile') }}" wire:navigate>Mon compte</a>
                <a class="nav-item !text-ink hover:!bg-soft" href="{{ route('admin.account.sessions') }}" wire:navigate>Mes sessions</a>
                <a class="nav-item !text-ink hover:!bg-soft" href="{{ route('admin.two-factor.setup') }}">Double authentification</a>
                <form method="POST" action="{{ route('logout') }}" data-logout>@csrf
                    <button type="submit" class="nav-item w-full !text-alert hover:!bg-soft">Se déconnecter</button>
                </form>
            </div>
        </div>
    </header>

    <main id="contenu" tabindex="-1" class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6">
        <h1 class="mb-6 text-[clamp(1.5rem,1.2rem+1.2vw,2rem)] font-extrabold leading-tight tracking-tight">{{ $heading ?? $title }}</h1>
        @if (($moduleTabs = \App\Support\AdminTabs::for(request()->route()?->getName())) !== [])
            <nav class="tabs mb-5" aria-label="Écrans du module">@foreach ($moduleTabs as $tab)<a href="{{ route($tab['route']) }}" wire:navigate @if ($tab['active']) aria-current="page" @endif>{{ $tab['label'] }}</a>@endforeach</nav>
        @endif
        {{ $slot }}
    </main>
    <footer class="px-6 pb-6 text-xs text-muted">BESYP · v{{ config('besyp.version', '0.1.0') }}</footer>
</div>
<div id="route-announcer" class="route-announcer" role="status" aria-live="polite" aria-atomic="true"></div>
<x-toast-bridge />
<livewire:admin.confirm-password />

{{-- Avertissement avant verrouillage (TS-41) : alertdialog 60 s avant, « Rester connecté » prolonge la session --}}
<dialog id="idle-dialog" role="alertdialog" aria-labelledby="idle-title" aria-describedby="idle-desc" class="dlg dlg--sm">
    <div class="dlg__panel">
        <header class="dlg__head"><h2 id="idle-title" class="text-xl font-extrabold">Votre session va être verrouillée</h2></header>
        <div class="dlg__body"><p id="idle-desc">Sans activité, la session sera verrouillée dans <strong data-idle-seconds>60</strong> secondes. Pensez à enregistrer votre travail.</p></div>
        <footer class="dlg__foot"><button type="button" class="btn btn-violet" data-idle-stay>Rester connecté</button></footer>
    </div>
</dialog>
@livewireScripts
</body>
</html>
