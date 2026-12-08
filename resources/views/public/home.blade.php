<x-layouts.public
    title="BESYP, réseau LGBTIQ du Bénin : santé et droits"
    description="BESYP, 1er réseau national des associations de personnes LGBTIQ au Bénin : santé, droits humains, lutte contre les violences."
    :canonical="url('/')">
    <section class="pghero on-dark">
        <div class="container">
            <h1>BESYP, réseau LGBTIQ du Bénin</h1>
            <p class="lead">Site en cours de conversion : les pages arrivent à la phase 4 du plan.</p>
        </div>
        <span class="rainbow-end" aria-hidden="true"></span><span class="wave-end" aria-hidden="true"></span>
    </section>
    <section class="band band-white nowt nowb pad-sm">
        <div class="container center">
            <h2>Le réseau en chiffres</h2>
            <p>
                <strong>{{ number_format($stats['members'], 0, ',', "\u{202F}") }}+</strong> membres engagés ·
                <strong>{{ $stats['associations'] }}+</strong> associations affiliées ·
                <strong>{{ $stats['years'] }}+</strong> années d’actions ·
                <strong>{{ $stats['partners'] }}+</strong> partenaires stratégiques
            </p>
        </div>
    </section>
</x-layouts.public>
