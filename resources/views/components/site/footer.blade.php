@php
    $reader = app(\App\Services\Site\ContentReader::class);
    $tagline = (string) $reader->setting('footer.tagline');
    $address = (string) $reader->setting('contact.address');
    $email = (string) $reader->setting('contact.email');
    $copyright = str_replace('{year}', (string) now()->year, (string) $reader->setting('footer.copyright'));
    $actions = $reader->navigation('footer_actions');
    $legal = $reader->navigation('footer_legal');
@endphp
<div class="rf">
<footer class="site-footer"><div class="container">
  <div class="ft">
    <div>
      <a class="logo-box" href="{{ url('/') }}" wire:navigate aria-label="BESYP, accueil"><img src="{{ asset('assets/img/logo-640.webp') }}" srcset="{{ asset('assets/img/logo-320.webp') }} 320w, {{ asset('assets/img/logo-640.webp') }} 640w" sizes="130px" width="640" height="346" alt="Logo BESYP" title="Logo BESYP – Bénin Synergies PLUS" decoding="async" loading="lazy"></a>
      <p class="small">{{ $tagline }}</p>
      <p class="ft-gap"><a class="btn btn-leaf btn-sm" href="https://forum.ganho.app" rel="noopener">FORUM GANXÔ <svg class="" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg></a></p>
      <div class="social"><a href="https://www.facebook.com/" rel="noopener" aria-label="BESYP sur Facebook"><svg class="" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a><a href="https://www.linkedin.com/" rel="noopener" aria-label="BESYP sur LinkedIn"><svg class="" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/></svg></a><a href="https://x.com/" rel="noopener" aria-label="BESYP sur X"><svg class="" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 4l11.7 16H20L8.3 4z"/><path d="M4 20l6.8-6.8M13.2 10.8 20 4"/></svg></a></div>
    </div>
    <div><h2>Nos Actions</h2><span class="brush left" aria-hidden="true"></span><ul class="small">
      @foreach ($actions as $l)<li><a href="{{ $l['href'] }}" wire:navigate>{{ $l['label'] }}</a></li>@endforeach</ul></div>
    <div class="loc"><h2><a href="{{ url('/contact') }}" wire:navigate>Nos contacts</a></h2><span class="brush left" aria-hidden="true"></span>
      <strong>Emplacement</strong><p class="small">{{ $address }}</p>
      <strong>Appelez-nous</strong><p class="small"><a href="tel:+22901965366">+229 01 96 53 66 00</a> / <a href="tel:+22901978942">01 97 89 42 20</a></p>
      <strong>Envoyez-nous un email</strong><p class="small"><a href="mailto:{{ $email }}">{{ $email }}</a></p></div>
    <div><h2>Rejoignez-nous</h2><span class="brush left" aria-hidden="true"></span>
      <form class="nl" action="{{ route('newsletter.store') }}" method="post" data-form="newsletter"><x-forms.head form="newsletter" :summary="false" /><label class="sr-only" for="nl-mail">Adresse e-mail</label><input id="nl-mail" name="email" type="email" placeholder="Adresse e-mail..." autocomplete="email" required aria-describedby="nl-info"><span class="sr-only" id="nl-info">Vous recevrez un e-mail de confirmation ; sans confirmation, rien ne vous sera envoyé. Désinscription possible à tout moment. Voir la politique de confidentialité.</span><button type="submit" aria-label="Envoyer"><svg class="" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg></button></form>
      <h2 class="ft-gap-lg"><a href="{{ url('/actualites') }}" wire:navigate>Galleries</a></h2><span class="brush left" aria-hidden="true"></span><div class="mini"><img src="{{ asset('assets/img/atelier-1-640.webp') }}" srcset="{{ asset('assets/img/atelier-1-640.webp') }} 640w, {{ asset('assets/img/atelier-1-1080.webp') }} 1080w" sizes="80px" width="640" height="427" alt="Atelier de BESYP : participantes et participants réunis lors d&#x27;une activité du réseau" title="Atelier de BESYP" decoding="async" loading="lazy"><img src="{{ asset('assets/img/atelier-2-640.webp') }}" srcset="{{ asset('assets/img/atelier-2-640.webp') }} 640w, {{ asset('assets/img/atelier-2-1080.webp') }} 1080w" sizes="80px" width="640" height="427" alt="Atelier de BESYP : participantes et participants réunis lors d&#x27;une activité du réseau" title="Atelier de BESYP" decoding="async" loading="lazy"><img src="{{ asset('assets/img/atelier-3-640.webp') }}" srcset="{{ asset('assets/img/atelier-3-640.webp') }} 640w, {{ asset('assets/img/atelier-3-1080.webp') }} 1080w" sizes="80px" width="640" height="427" alt="Atelier de BESYP : participantes et participants réunis lors d&#x27;une activité du réseau" title="Atelier de BESYP" decoding="async" loading="lazy"><img src="{{ asset('assets/img/atelier-4-640.webp') }}" srcset="{{ asset('assets/img/atelier-4-640.webp') }} 640w, {{ asset('assets/img/atelier-4-1080.webp') }} 1080w" sizes="80px" width="640" height="427" alt="Atelier de BESYP : participantes et participants réunis lors d&#x27;une activité du réseau" title="Atelier de BESYP" decoding="async" loading="lazy"></div></div>
  </div>
  <p class="copy-line">{{ $copyright }}</p>
  <nav class="legal-links" aria-label="Informations légales">@foreach ($legal as $l)<a href="{{ $l['href'] }}" wire:navigate>{{ $l['label'] }}</a>@endforeach<button type="button" data-cookie-settings>Gérer les cookies</button></nav>
</div></footer>
</div>