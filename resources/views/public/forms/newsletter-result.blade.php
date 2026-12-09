<x-layouts.public :seo="$seo" family="site">
<x-site.hero :title="$title" :crumbs="[]" :current="$title" />
<section class="band band-white py-16"><div class="container max-w-3xl">
  <p class="text-lg text-muted" role="status">{{ $text }}</p>
  <p class="mt-8"><a class="btn btn-violet" href="{{ url('/') }}">Retour à l’accueil</a></p>
</div></section>
</x-layouts.public>
