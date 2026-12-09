@php
    $others = collect($events)->where('slug', '!=', $event['slug'])->values();
    // Habillage par catégorie, comme dans le statique : fond de carte / de colonne, pastille, bouton
    $themes = ['advocacy' => ['bg-lilac', 'bg-violet', 'btn-violet'], 'culture' => ['bg-rose-50', 'bg-night', 'btn-ink'], 'health' => ['bg-mint-50', 'bg-night', 'btn-ink']];
    $self = $themes[$event['category']] ?? $themes['advocacy'];
    $icon = '<svg class="icon !h-5 !w-5" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
@endphp
<x-layouts.public :title="$event['seo_title']" :description="$event['seo_description']" family="site" :og-type="'article'">
<section class="on-dark relative overflow-hidden bg-night pb-28 pt-12 text-white sm:pb-36 sm:pt-16" aria-labelledby="titre-page">
  <div class="stripes stripes-thin bottom-6 hidden sm:block" aria-hidden="true"></div>
  <div class="container relative z-10">
    <nav aria-label="Fil d’Ariane" class="mb-6 text-muted-night"><ol class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm"><li><a class="underline decoration-white/30 hover:decoration-white" href="{{ url('/') }}" wire:navigate.hover>Accueil</a></li><li aria-hidden="true">/</li><li><a class="underline decoration-white/30 hover:decoration-white" href="{{ url('/evenements') }}" wire:navigate.hover>Événements</a></li><li aria-hidden="true">/</li><li aria-current="page" class="font-bold text-white">{{ $event['breadcrumb'] }}</li></ol></nav>
    <div class="grid items-end gap-10 lg:grid-cols-[1.4fr_1fr]">
      <div>
        <h1 id="titre-page" class="max-w-[18ch] text-white sm:max-w-[22ch]">{!! $event['title_html'] !!}</h1>
        <p class="mt-5 max-w-[56ch] text-lg text-muted-night sm:text-xl">{{ $event['lead'] }}</p>
      </div>
      @if ($event['poster'])
      <div class="mx-auto w-full max-w-[360px] overflow-hidden rounded-card-lg bg-white shadow-lift lg:ml-auto gn-ar-1-1"><x-picture :image="$event['poster']" sizes="(min-width:1024px) 380px, 80vw" class="h-full w-full object-cover" :priority="true" /></div>
      @endif
    </div>
  </div>
</section>

<section class="band band-white" aria-labelledby="titre-evenement">
  <div class="container grid gap-10 lg:grid-cols-[1.3fr_.7fr]">
    <div class="reveal">
      {!! $event['body'] !!}
      @if ($event['closing_quote'])<blockquote class="mt-8 rounded-card bg-night p-6 text-white sm:p-8"><p class="text-lg font-bold">{{ $event['closing_quote'] }}</p></blockquote>@endif
    </div>
    <aside class="reveal self-start rounded-card-lg {{ $self[0] }} p-7 sm:p-9 lg:sticky lg:top-28" aria-labelledby="titre-aside">
      <h2 id="titre-aside" class="text-2xl">Aller plus loin</h2>
      <ul class="mt-5 grid gap-3">
        @foreach ($event['cta'] as $cta)
        <li><a class="btn btn-{{ $cta['style'] }} w-full" href="{{ url($cta['url']) }}" wire:navigate.hover>{{ $cta['label'] }}@if ($loop->first) {!! $icon !!}@endif</a></li>
        @endforeach
      </ul>
    </aside>
  </div>
</section>

@if ($others->isNotEmpty())
<section class="band band-lilac" aria-labelledby="titre-autres-evenements">
  <div class="container">
    <h2 id="titre-autres-evenements" class="reveal">Découvrir aussi</h2>
    <div class="mt-10"><div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,300px),1fr))] gap-6">
      @foreach ($others as $o)
      @php($t = $themes[$o['category']] ?? $themes['advocacy'])
      <article class="reveal flex flex-col overflow-hidden rounded-card-lg {{ $t[0] }} text-ink">
        @if ($o['card'])<x-picture :image="$o['card']" sizes="(min-width:1024px) 380px, (min-width:640px) 45vw, 90vw" class="aspect-square w-full object-cover" />@endif
        <div class="flex flex-1 flex-col items-start gap-4 p-6 sm:p-8">
          <span class="chip {{ $t[1] }} text-white">{{ $o['tag_label'] }}</span>
          <h3>{{ $o['title'] }}</h3>
          <p class="text-muted">{{ $o['summary'] }}</p>
          <a class="btn {{ $t[2] }} mt-auto" href="{{ url('/evenements/'.$o['slug']) }}" wire:navigate.hover>Lire la suite<span class="sr-only"> sur {{ $o['title'] }}</span> {!! $icon !!}</a>
        </div>
      </article>
      @endforeach
    </div></div>
  </div>
</section>
@endif

<x-site.sections :sections="$shared" />
</x-layouts.public>
