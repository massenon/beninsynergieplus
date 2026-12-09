<x-layouts.public :seo="$seo" family="site">
<x-site.hero title="Recevoir les informations de BESYP" lead="Inscrivez-vous : vous confirmerez par un lien reçu par e-mail." :crumbs="[]" current="Informations" />
<section class="band band-white py-16"><div class="container max-w-3xl">
  <form action="{{ route('newsletter.store') }}" method="post" novalidate class="grid gap-5" data-fm data-form="newsletter">
    <x-forms.head form="newsletter" />
    <x-forms.field form="newsletter" name="email" label="Adresse e-mail" type="email" required autocomplete="email" inputmode="email" max="190" hint="Un e-mail de confirmation vous sera envoyé. Sans confirmation, vous ne recevrez rien. Désinscription possible à tout moment." />
    <div><button class="btn btn-violet" type="submit" data-fm-submit>M’inscrire</button></div>
  </form>
</div></section>
</x-layouts.public>
