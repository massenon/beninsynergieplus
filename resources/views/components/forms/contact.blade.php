@php($fs = app(\App\Services\Forms\FormState::class))
<form class="mt-6 grid gap-5" action="{{ route('contact.store') }}" method="post" novalidate data-fm data-form="contact">
  <x-forms.head form="contact" />
  <div class="grid gap-5 sm:grid-cols-2">
    <x-forms.field form="contact" name="name" label="Nom" required autocomplete="name" max="120" />
    <x-forms.field form="contact" name="email" label="E-mail" type="email" required autocomplete="email" inputmode="email" max="190" />
    <x-forms.field form="contact" name="phone" label="Téléphone" type="tel" autocomplete="tel" inputmode="tel" max="30" />
    <div class="field">
      <label for="contact-subject">Motif <span class="text-violet" aria-hidden="true">*</span><span class="sr-only">(obligatoire)</span></label>
      <select class="input" id="contact-subject" name="subject" required @if ($fs->failed('contact') && $fs->error('subject')) aria-invalid="true" aria-describedby="contact-subject-err" @endif>
        @foreach (\App\Enums\ContactSubject::cases() as $s)
          <option value="{{ $s->value }}" @selected($fs->old('subject', 'general') === $s->value)>{{ $s->label() }}</option>
        @endforeach
      </select>
      @if ($fs->failed('contact') && $fs->error('subject'))<p class="fm-err" id="contact-subject-err">{{ $fs->error('subject') }}</p>@endif
    </div>
  </div>
  <x-forms.field form="contact" name="message" label="Message" textarea :rows="6" required max="5000" />
  <p class="fm-note">Ce site n’est pas un service d’urgence. En cas de danger immédiat, contactez les secours de votre pays ; pour une alerte de violence basée sur le genre, utilisez l’<a class="font-bold text-indigo underline" href="https://ganho.app" rel="noopener">alerte GANXÔ</a>.</p>
  <x-forms.consent form="contact" />
  <p class="text-sm text-muted"><span class="text-violet" aria-hidden="true">*</span> Champs obligatoires.</p>
  <div><button class="btn btn-violet" type="submit" data-fm-submit>Envoyer le message</button></div>
</form>
