@props(['data'])
{{-- Seul émetteur des balises SEO (SRS §8.1) : title, description, canonical, robots, Open Graph, Twitter, JSON-LD, icônes, manifeste. --}}
<title>{{ $data->title }}</title>
@if ($data->description !== '')
<meta name="description" content="{{ $data->description }}">
@endif
<meta name="robots" content="{{ $data->robots }}">
<meta name="theme-color" content="#0B0B14">
<link rel="canonical" href="{{ $data->canonical }}">
<meta property="og:type" content="{{ $data->ogType }}"><meta property="og:locale" content="fr_FR"><meta property="og:site_name" content="BESYP">
<meta property="og:title" content="{{ $data->ogTitle }}">
@if ($data->ogDescription !== '')<meta property="og:description" content="{{ $data->ogDescription }}">@endif
<meta property="og:url" content="{{ $data->canonical }}">
<meta property="og:image" content="{{ $data->image }}"><meta property="og:image:width" content="{{ $data->imageWidth }}"><meta property="og:image:height" content="{{ $data->imageHeight }}">
@if ($data->imageAlt !== '')<meta property="og:image:alt" content="{{ $data->imageAlt }}">@endif
@if ($data->ogType === 'article')
@if ($data->publishedTime)<meta property="article:published_time" content="{{ $data->publishedTime }}">@endif
@if ($data->modifiedTime)<meta property="article:modified_time" content="{{ $data->modifiedTime }}">@endif
@endif
<meta name="twitter:card" content="summary_large_image">@if (filled($tw = \App\Models\Setting::get('seo.twitter_handle')))<meta name="twitter:site" content="{{ $tw }}">@endif<meta name="twitter:title" content="{{ $data->ogTitle }}">
@if ($data->ogDescription !== '')<meta name="twitter:description" content="{{ $data->ogDescription }}">@endif
<meta name="twitter:image" content="{{ $data->image }}">
@if ($data->imageAlt !== '')<meta name="twitter:image:alt" content="{{ $data->imageAlt }}">@endif
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icons/favicon-32.png') }}"><link rel="icon" type="image/png" sizes="16x16" href="{{ asset('icons/favicon-16.png') }}"><link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ route('manifest') }}">
@if ($data->graph !== [])
<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! $data->jsonLd() !!}</script>
@endif
