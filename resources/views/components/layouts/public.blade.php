@props(['title', 'description' => '', 'canonical' => null, 'robots' => 'index,follow,max-image-preview:large', 'schema' => null, 'ogImage' => null, 'ogType' => 'website', 'family' => 'refonte'])
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<x-seo :title="$title" :description="$description" :canonical="$canonical" :robots="$robots" :og-image="$ogImage" :og-type="$ogType" />
<link rel="preload" href="{{ Vite::asset('resources/fonts/Montserrat-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
{{-- Deux familles de balisage dans le statique : « refonte » (accueil, légal, 404) et « site » (Tailwind compilé). Une feuille de base par famille. --}}
@if ($family === 'site')
@vite(['resources/css/besyp-site.css', 'resources/css/footer.css', 'resources/css/cookies.css', 'resources/css/site.css', 'resources/js/public.js'])
@else
@vite(['resources/css/refonte.css', 'resources/css/chrome.css', 'resources/css/footer.css', 'resources/css/cookies.css', 'resources/css/site.css', 'resources/js/public.js'])
@endif
<script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add("js")</script>
@if ($schema)
<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
@livewireStyles
@stack('head')
</head>
<body class="min-h-screen" data-zone="public" data-family="{{ $family }}">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<x-site.header :family="$family" />
<main id="contenu" tabindex="-1">
{{ $slot }}
</main>
<x-site.footer />
@persist('cookies')
<x-site.cookie-banner />
@endpersist
<div id="route-announcer" class="route-announcer" role="status" aria-live="polite" aria-atomic="true"></div>
<x-toast-bridge />
@livewireScripts
@stack('scripts')
</body>
</html>
