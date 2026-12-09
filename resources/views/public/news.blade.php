<x-layouts.public title="Actualités | BESYP" description="Actualités du réseau BESYP : articles et affiches des activités, formations et campagnes." family="site">
<x-site.hero title="Actualités" lead="Les articles et les affiches des activités du réseau BESYP." />
@if (count($articles) > 0)
<section class="band band-white" aria-labelledby="titre-articles">
  <div class="container">
    <h2 id="titre-articles" class="reveal">Articles</h2>
    <div class="mt-10 grid grid-cols-[repeat(auto-fit,minmax(min(100%,300px),1fr))] gap-6">
      @foreach ($articles as $a)
      <article class="reveal flex flex-col overflow-hidden rounded-card-lg bg-lilac text-ink">
        @if ($a['cover'])<x-picture :image="$a['cover']" sizes="(min-width:1024px) 380px, (min-width:640px) 45vw, 90vw" class="aspect-video w-full object-cover" />@endif
        <div class="flex flex-1 flex-col items-start gap-4 p-6 sm:p-8">
          <h3>{{ $a['title'] }}</h3>
          <p class="text-muted">{{ $a['excerpt'] }}</p>
          <a class="btn btn-ink mt-auto" href="{{ url('/actualites/'.$a['slug']) }}" wire:navigate.hover>Lire l’article<span class="sr-only"> : {{ $a['title'] }}</span></a>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>
@endif
<section class="band {{ count($articles) > 0 ? 'band-lilac' : 'band-white' }}" aria-labelledby="titre-affiches">
  <div class="container">
    <h2 id="titre-affiches" class="reveal">Les affiches de nos activités</h2>
    @if (count($posters) === 0)
    <p class="mt-6 text-lg text-muted">Aucune affiche n’est publiée pour le moment.</p>
    @else
    <ul class="mt-10 grid grid-cols-[repeat(auto-fill,minmax(min(100%,220px),1fr))] gap-5">
      @foreach ($posters as $p)
      <li class="reveal overflow-hidden rounded-card bg-white shadow-soft">
        @if ($p['image'])<x-picture :image="$p['image']" sizes="(min-width:1024px) 240px, (min-width:640px) 30vw, 45vw" class="h-auto w-full" />@endif
        <p class="p-4 text-sm font-bold">{{ $p['title'] }}</p>
      </li>
      @endforeach
    </ul>
    @endif
  </div>
</section>
</x-layouts.public>
