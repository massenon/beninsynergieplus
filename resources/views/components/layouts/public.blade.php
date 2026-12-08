@props(['title', 'description' => '', 'canonical' => null, 'robots' => 'index,follow,max-image-preview:large', 'schema' => null])
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<x-seo :title="$title" :description="$description" :canonical="$canonical" :robots="$robots" />
<link rel="preload" href="{{ Vite::asset('resources/fonts/Montserrat-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
@vite(['resources/css/refonte.css', 'resources/css/chrome.css', 'resources/css/footer.css', 'resources/css/cookies.css', 'resources/css/site.css', 'resources/js/public.js'])
<script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add("js")</script>
@if ($schema)
<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
@livewireStyles
@stack('head')
</head>
<body class="min-h-screen" data-zone="public">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<x-site.header />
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
