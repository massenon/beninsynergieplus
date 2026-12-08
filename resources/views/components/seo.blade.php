@props([
    'title',
    'description' => '',
    'canonical' => null,
    'robots' => 'index,follow,max-image-preview:large',
    'ogImage' => null,
    'ogType' => 'website',
])
@php
    $canonical = $canonical ?? url()->current();
    $ogImage = $ogImage ?? rtrim(config('besyp.canonical_url'), '/').'/assets/img/og-default.jpg';
@endphp
<title>{{ $title }}</title>
@if ($description)
<meta name="description" content="{{ $description }}">
@endif
<meta name="robots" content="{{ $robots }}">
<meta name="theme-color" content="#0B0B14">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="{{ $ogType }}"><meta property="og:locale" content="fr_FR"><meta property="og:site_name" content="BESYP">
<meta property="og:title" content="{{ $title }}">
@if ($description)<meta property="og:description" content="{{ $description }}">@endif
<meta property="og:url" content="{{ $canonical }}"><meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $title }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="{{ asset('icons/favicon-32.png') }}"><link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
