<x-layouts.public :seo="$seo" family="site">
<x-site.hero title="Se désinscrire" :crumbs="[]" current="Se désinscrire" />
<section class="band band-white py-16"><div class="container max-w-3xl">
  <p class="text-lg text-muted">Confirmez-vous ne plus vouloir recevoir les informations de BESYP à cette adresse ?</p>
  <form method="post" action="{{ request()->fullUrl() }}" class="mt-6"><button class="btn btn-violet" type="submit">Oui, me désinscrire</button></form>
</div></section>
</x-layouts.public>
