<x-layouts.public :seo="$seo">
<section class="pghero on-dark"><div class="container"><h1>{{ $doc['h1'] }}</h1>
<nav class="crumbs" aria-label="Fil d'Ariane"><a href="{{ url('/') }}" wire:navigate>Accueil</a>@foreach ($trail as $crumb)<span aria-hidden="true">›</span><span>{{ $crumb['label'] }}</span>@endforeach</nav></div><span class="rainbow-end" aria-hidden="true"></span><span class="wave-end" aria-hidden="true"></span></section>
<section class="band band-white nowt nowb pad-sm"><div class="container"><div class="prose legal">
{!! $doc['body'] !!}
</div></div></section>
</x-layouts.public>
