@props(['title', 'lead' => null, 'trail' => null, 'crumbs' => [], 'current' => null])
{{-- En-tête de page de la famille « site » (même balisage que « Qui sommes-nous »). --}}
<section class="on-dark relative overflow-hidden bg-night pb-28 pt-12 text-white sm:pb-36 sm:pt-16" aria-labelledby="titre-page">
  <div class="stripes stripes-thin bottom-6 hidden sm:block" aria-hidden="true"></div>
  <div class="container relative z-10">
    @php($trail ??= [...collect($crumbs)->map(fn ($href, $label) => ['label' => $label, 'path' => $href])->values()->all(), ['label' => $current ?: $title, 'path' => request()->path()]])
    <x-site.crumbs :trail="$trail" />
    <div class="grid items-end gap-10 lg:grid-cols-[1.4fr_1fr]">
      <div>
        <h1 id="titre-page" class="max-w-[18ch] text-white sm:max-w-[22ch]">{{ $title }}</h1>
        @if ($lead)<p class="mt-5 max-w-[56ch] text-lg text-muted-night sm:text-xl">{{ $lead }}</p>@endif
      </div>
    </div>
  </div>
</section>
