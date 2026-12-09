@props(['code', 'title', 'message'])
{{-- Page d'erreur autonome au design BESYP : aucune dépendance à la session, à Livewire ni à la base. --}}
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }} | BESYP</title>
<meta name="description" content="{{ $message }}">
<meta name="robots" content="noindex,follow">
<meta name="theme-color" content="#0B0B14">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="preload" href="{{ Vite::asset('resources/fonts/Montserrat-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
@vite(['resources/css/refonte.css', 'resources/css/chrome.css', 'resources/css/footer.css', 'resources/css/site.css', 'resources/css/forms.css', 'resources/js/public.js'])
<script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add("js")</script>
</head>
<body class="min-h-screen" data-zone="public">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<x-site.header />
<main id="contenu" tabindex="-1">
<section class="pghero on-dark"><div class="container"><h1>{{ $title }}</h1>
<p class="lead">Erreur {{ $code }}</p></div><span class="rainbow-end" aria-hidden="true"></span><span class="wave-end" aria-hidden="true"></span></section>
<section class="band band-white nowt nowb pad-sm"><div class="container center">
<p class="err-text">{{ $message }}</p>
<p class="err-cta"><a class="btn btn-leaf" href="{{ url('/') }}">Retour à l’accueil</a></p>
</div></section>
</main>
<x-site.footer />
</body>
</html>
