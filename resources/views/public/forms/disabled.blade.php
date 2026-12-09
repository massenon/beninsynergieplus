<x-layouts.public :seo="app(\App\Services\Seo\SeoBuilder::class)->noindex('Formulaire momentanément indisponible | BESYP', 'Les formulaires sont momentanément fermés.', '/contact')" family="site">
<x-site.hero title="Formulaire momentanément indisponible" lead="Nous ne pouvons pas enregistrer votre envoi pour le moment." :crumbs="[]" current="Indisponible" />
<section class="band band-white py-16"><div class="container max-w-3xl">
  <p class="text-lg text-muted">Le formulaire est temporairement fermé. Vous pouvez nous joindre directement :</p>
  <ul class="tick mt-6 grid gap-2 text-muted">
    <li>Téléphone : <a class="font-bold text-indigo underline" href="tel:+2290196536600">+229 01 96 53 66 00</a></li>
    <li>WhatsApp : <a class="font-bold text-indigo underline" href="https://wa.me/2290197894220" rel="noopener">+229 01 97 89 42 20</a></li>
    <li>E-mail : <a class="font-bold text-indigo underline" href="mailto:contact@beninsynergieplus.org">contact@beninsynergieplus.org</a></li>
  </ul>
  <p class="mt-8"><a class="btn btn-violet" href="{{ url('/') }}">Retour à l’accueil</a></p>
</div></section>
</x-layouts.public>
