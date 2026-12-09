@props(['family' => 'refonte'])
@php
    $navReader = app(\App\Services\Site\ContentReader::class);
    $navItems = $navReader->navigation('header');
    $cta = $navReader->navigation('header_actions')[0] ?? null;
@endphp
<header data-site-chrome class="{{ $family === 'site' ? '' : 'sx ' }}on-dark sticky top-0 z-50 bg-night text-white">
  <div class="container flex flex-wrap items-center justify-between gap-4 py-3 lg:flex-nowrap">
    <a href="{{ url('/') }}" wire:navigate class="inline-flex rounded-2xl bg-white p-1.5 shadow-soft" aria-label="BESYP, retour à l’accueil"><picture><source type="image/webp" srcset="{{ asset('assets/img/logo-besyp-320.webp') }} 320w, {{ asset('assets/img/logo-besyp-640.webp') }} 640w" sizes="132px"><img src="{{ asset('assets/img/logo-besyp-640.webp') }}" srcset="{{ asset('assets/img/logo-besyp-320.webp') }} 320w, {{ asset('assets/img/logo-besyp-640.webp') }} 640w" sizes="132px" width="640" height="346" alt="Logo BESYP – Bénin Synergies PLUS" title="Logo BESYP – Bénin Synergies PLUS" decoding="async" class="h-auto w-[110px] sm:w-[132px]"></picture></a>
    <nav aria-label="Navigation principale" class="flex flex-1 items-center justify-end gap-2">
      <div id="menu" class="nav-panel flex-col gap-1 border-t border-white/10 bg-night px-4 pb-6 pt-3 lg:flex-row lg:items-center lg:gap-1 lg:border-0 lg:bg-transparent lg:p-0">
        <ul class="flex flex-col gap-1 lg:flex-row lg:items-center">@foreach ($navItems as $n)<li>@if ($n['external'])<a class="nav-link inline-flex items-center gap-1.5" href="{{ $n['href'] }}" rel="noopener">{{ $n['label'] }} <svg class="icon !h-4 !w-4" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 3h6v6M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></a>@else<a class="nav-link" href="{{ url($n['href']) }}" wire:navigate.hover @if (request()->is(trim($n['path'], '/'), ...(in_array($n['path'], ['/actualites'], true) ? [trim($n['path'], '/').'/*'] : []))) aria-current="page" @endif>{{ $n['label'] }}</a>@endif</li>@endforeach</ul>
        @if ($cta)<a class="btn btn-sun mt-3 lg:ml-3 lg:mt-0" href="{{ url($cta['href']) }}" wire:navigate.hover><svg class="icon !h-5 !w-5" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg> {{ $cta['label'] }}</a>@endif
      </div>
      <button type="button" class="inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-white/40 lg:hidden" aria-expanded="false" aria-controls="menu" id="menu-btn">
        <span class="sr-only">Menu</span>
        <span data-open><svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16"/></svg></span><span data-close hidden><svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
      </button>
    </nav>
  </div>
</header>
