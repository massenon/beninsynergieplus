<x-layouts.public :seo="$seo" family="site">
<x-site.hero :title="$title" :lead="$text" :crumbs="[]" :current="$title" />
<section class="band band-white py-16"><div class="container max-w-3xl">
  <div role="status" aria-live="polite" class="rounded-card-lg bg-lilac p-6 sm:p-10">
    @if ($reference !== '')<p class="text-lg">Votre référence : <strong>{{ $reference }}</strong>. Conservez-la si vous nous écrivez.</p>@endif
    @if ($form === 'donation')
      <p class="mt-4 text-muted">Notre équipe vous écrit personnellement, en principe sous {{ $days }} jours, avec les coordonnées de paiement correspondant au mode choisi. Un e-mail de confirmation vous a été envoyé.</p>
    @elseif ($form === 'membership')
      <p class="mt-4 text-muted">L’équipe examine votre demande et vous répond en principe sous {{ $days }} jours. Si vous avez demandé un compte membre, un e-mail vous permet de l’activer.</p>
    @elseif ($form === 'contact')
      <p class="mt-4 text-muted">Nous vous répondons en principe sous {{ $days }} jours.</p>
    @endif
  </div>
  <p class="mt-8"><a class="btn btn-violet" href="{{ url('/') }}">Retour à l’accueil</a></p>
</div></section>
</x-layouts.public>
