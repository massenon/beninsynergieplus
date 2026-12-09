{{-- Bandeau de cookies repris de besyp-refonte (clé localStorage « besyp-cookies », 12 mois). --}}
@php($analyticsOn = \App\Support\Analytics::enabled())
<div id="ck-banner" class="ck-banner" role="dialog" aria-labelledby="ck-t" aria-live="polite" hidden
     data-nonce="{{ Vite::cspNonce() }}" data-months="{{ max(1, min(13, (int) (\App\Models\Setting::get('cookies.memory_months') ?: 12))) }}"
     @if ($analyticsOn) data-analytics-src="{{ \App\Support\Analytics::scriptUrl() }}" data-analytics-site="{{ \App\Support\Analytics::siteId() }}" @endif>
    <h2 id="ck-t">{{ \App\Models\Setting::get('cookies.banner_title') ?: 'Vos cookies, votre choix' }}</h2>
    <p>
        @if (filled(\App\Models\Setting::get('cookies.banner_text')))
            {{ \App\Models\Setting::get('cookies.banner_text') }}
        @elseif ($analyticsOn)
            Avec votre accord, nous mesurons l’audience du site de façon anonyme, sans cookie tiers ni publicité. Sans votre accord, aucun outil de mesure n’est chargé.
        @else
            Ce site n’utilise ni publicité ni outil de mesure d’audience. Il mémorise seulement ce choix sur votre appareil.
        @endif
        Voir la <a href="{{ url('/politique-de-cookies') }}" wire:navigate>politique de cookies</a> et la <a href="{{ url('/politique-de-confidentialite') }}" wire:navigate>politique de confidentialité</a>.
    </p>
    <div class="ck-row">
        <button type="button" class="ck-btn ck-main" data-ck="all">{{ \App\Models\Setting::get('cookies.btn_accept') ?: 'Tout accepter' }}</button>
        <button type="button" class="ck-btn" data-ck="none">{{ \App\Models\Setting::get('cookies.btn_refuse') ?: 'Refuser les optionnels' }}</button>
    </div>
</div>
