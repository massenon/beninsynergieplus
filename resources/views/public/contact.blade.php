<x-layouts.public :seo="$seo" family="site">
<x-site.hero title="Contact" lead="Une question, un témoignage, un partenariat ? Écrivez-nous ou appelez-nous." :trail="$seo->breadcrumbs" />
<section class="band band-white py-16" aria-labelledby="titre-formulaire-contact">
  <div class="container max-w-3xl">
    <div class="rounded-card-lg bg-lilac p-6 sm:p-10">
      <h2 id="titre-formulaire-contact">Écrivez-nous</h2>
      <x-forms.contact />
    </div>
  </div>
</section>
<x-site.sections :sections="array_slice($shared, 1, 1)" />
</x-layouts.public>
