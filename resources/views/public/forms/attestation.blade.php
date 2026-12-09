<x-layouts.public :seo="$seo" family="site">
<x-site.hero title="Vérification d’attestation de don" :crumbs="[]" current="Vérification" />
<section class="band band-white py-16"><div class="container max-w-3xl" role="status">
  @if ($certificate && ! $certificate->voided_at)
    <p class="text-lg"><strong>Attestation valide.</strong> Numéro {{ $certificate->number }}, émise le {{ $certificate->issued_at->translatedFormat('j F Y') }} pour un don de {{ $certificate->donation->formattedAmount() }}.</p>
    <p class="mt-4 text-muted">Ce document n’est pas un reçu fiscal et n’ouvre pas droit à une réduction d’impôt.</p>
  @elseif ($certificate)
    <p class="text-lg"><strong>Attestation annulée.</strong> Le numéro {{ $certificate->number }} n’est plus valable.</p>
  @else
    <p class="text-lg"><strong>Code inconnu.</strong> Aucune attestation ne correspond à ce code.</p>
  @endif
</div></section>
</x-layouts.public>
