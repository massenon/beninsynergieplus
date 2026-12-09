@php
    $fs = app(\App\Services\Forms\FormState::class);
    $openStep = 1;
    if ($fs->failed('membership')) {
        $openStep = min(array_map(fn ($f) => \App\Http\Requests\Public\MembershipRequest::stepOf($f), array_keys($fs->errors->messages()) ?: ['x']));
        if ($fs->errors->has('form')) { $openStep = 3; }
    }
@endphp
<form class="mt-6 grid gap-5" action="{{ route('membership.store') }}" method="post" novalidate data-fm data-form="membership" data-wizard data-open-step="{{ $openStep }}">
  <x-forms.head form="membership" />
  <ol class="fm-steps" aria-label="Étapes de l’adhésion" data-steps hidden>
    <li data-step-label="1">Qui êtes-vous ?</li><li data-step-label="2">Votre profil</li><li data-step-label="3">Vos motivations</li>
  </ol>
  <p class="fm-stepinfo" data-stepinfo role="status" aria-live="polite" hidden></p>

  <fieldset class="fm-step" data-step="1">
    <legend class="fm-step__title" tabindex="-1">Étape 1 sur 3 : qui êtes-vous ?</legend>
    <div class="grid gap-5 sm:grid-cols-2">
      <x-forms.field form="membership" name="first_name" label="Prénom" required autocomplete="given-name" max="120" />
      <x-forms.field form="membership" name="last_name" label="Nom" required autocomplete="family-name" max="120" />
      <x-forms.field form="membership" name="email" label="E-mail" type="email" required autocomplete="email" inputmode="email" max="190" />
      <x-forms.field form="membership" name="phone" label="Téléphone" type="tel" autocomplete="tel" inputmode="tel" max="30" />
    </div>
  </fieldset>

  <fieldset class="fm-step" data-step="2">
    <legend class="fm-step__title" tabindex="-1">Étape 2 sur 3 : votre profil</legend>
    <div class="grid gap-5">
      <x-forms.field form="membership" name="profession" label="Profession" autocomplete="organization-title" max="190" />
      <div class="grid gap-5 sm:grid-cols-2">
        <x-forms.field form="membership" name="address" label="Adresse" autocomplete="street-address" max="255" />
        <x-forms.field form="membership" name="city" label="Ville" autocomplete="address-level2" max="120" />
      </div>
      <fieldset class="field">
        <legend class="text-lg font-extrabold">Centres d’intérêt</legend>
        <div class="mt-2 grid gap-3 sm:grid-cols-2">
          @foreach (\App\Enums\InterestArea::cases() as $area)
            <label class="choice"><input type="checkbox" name="interests[]" value="{{ $area->value }}" @checked($fs->checked('interests', $area->value))> {{ $area->label() }}</label>
          @endforeach
        </div>
      </fieldset>
      <x-forms.field form="membership" name="skills" label="Compétences particulières" textarea :rows="3" max="2000" />
    </div>
  </fieldset>

  <fieldset class="fm-step" data-step="3">
    <legend class="fm-step__title" tabindex="-1">Étape 3 sur 3 : vos motivations</legend>
    <div class="grid gap-5">
      <x-forms.field form="membership" name="motivations" label="Motivations pour rejoindre l’association" textarea required max="3000" hint="Quelques phrases suffisent (20 caractères au moins)." />
      <x-forms.field form="membership" name="experience" label="Expérience associative antérieure" textarea :rows="3" max="2000" />
      <div class="fm-recap" data-recap hidden></div>
      <label class="choice"><input type="checkbox" name="newsletter_optin" value="1" @checked($fs->checked('newsletter_optin'))> Je souhaite aussi recevoir les informations de BESYP (un e-mail de confirmation me sera envoyé)</label>
      <label class="choice"><input type="checkbox" name="create_account" value="1" @checked($fs->checked('create_account'))> Je souhaite aussi créer mon compte membre (un e-mail me permettra de vérifier mon adresse et de choisir mon mot de passe)</label>
      <x-forms.consent form="membership" />
    </div>
  </fieldset>

  <p class="text-sm text-muted"><span class="text-violet" aria-hidden="true">*</span> Champs obligatoires.</p>
  <div class="fm-actions">
    <button class="btn btn-line" type="button" data-prev hidden>Précédent</button>
    <button class="btn btn-violet" type="button" data-next hidden>Suivant</button>
    <button class="btn btn-violet" type="submit" data-fm-submit data-final>Je deviens membre</button>
  </div>
</form>
