@props(['title', 'heading' => null])
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<x-seo :data="app(\App\Services\Seo\SeoBuilder::class)->noindex($title.' | BESYP')" />
<link rel="preload" href="{{ Vite::asset('resources/fonts/Montserrat-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
@vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body data-zone="auth" class="min-h-screen bg-night text-ink font-sans on-dark">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<div class="flex min-h-screen flex-col items-center justify-center gap-6 px-4 py-10">
    <a href="{{ route('home') }}" class="inline-flex rounded-2xl bg-white p-1.5 shadow-soft" aria-label="BESYP, retour au site">
        <img src="{{ asset('assets/img/logo-320.webp') }}" srcset="{{ asset('assets/img/logo-320.webp') }} 320w, {{ asset('assets/img/logo-640.webp') }} 640w" sizes="132px" width="640" height="346" alt="Logo BESYP – Bénin Synergies PLUS" class="h-auto w-[132px]">
    </a>
    <main id="contenu" tabindex="-1" class="w-full max-w-[440px] rounded-[28px] bg-white p-7 shadow-soft sm:p-9">
        <span class="brush mb-5" aria-hidden="true"></span>
        <h1 class="mb-5 text-[1.6rem] font-extrabold leading-tight tracking-tight">{{ $heading ?? $title }}</h1>
        {{ $slot }}
    </main>
    <a href="{{ route('home') }}" class="text-sm font-semibold text-white underline underline-offset-4">Retour au site</a>
</div>
<x-toast-bridge />
</body>
</html>
