<x-layouts.public :title="$article->meta_title ?: $article->title" :description="(string) ($article->meta_description ?: $article->excerpt)" family="site" og-type="article">
<x-site.hero :title="$article->title" :lead="$article->excerpt" :crumbs="['Actualités' => '/actualites']" :current="\Illuminate\Support\Str::limit($article->title, 48)" />
<section class="band band-white" aria-labelledby="titre-page">
  <div class="container">
    <article class="prose legal mx-auto max-w-3xl">
      @if ($cover)<x-picture :image="$cover" sizes="(min-width:1024px) 760px, 92vw" class="mb-6 h-auto w-full rounded-card" :priority="true" />@endif
      @if ($article->published_at)<p><em>Publié le {{ $article->published_at->translatedFormat('j F Y') }}@if ($article->author_name) · {{ $article->author_name }}@endif</em></p>@endif
      {!! $body !!}
    </article>
  </div>
</section>
<x-site.sections :sections="$shared" />
</x-layouts.public>
