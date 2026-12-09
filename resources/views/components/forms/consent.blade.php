@props(['form'])
{{-- Consentement (EC-04) : case NON précochée, lien vers la politique, information sur la conservation. --}}
@php
    $fs = app(\App\Services\Forms\FormState::class);
    $id = $form.'-consent';
    $err = $fs->failed($form) ? $fs->error('consent') : null;
@endphp
<div class="field">
  <label class="choice fm-consent" for="{{ $id }}"><input type="checkbox" id="{{ $id }}" name="consent" value="1" required @checked($fs->checked('consent')) aria-describedby="{{ $id }}-info{{ $err ? ' '.$id.'-err' : '' }}" @if ($err) aria-invalid="true" @endif>
    <span>J’ai lu la <a class="font-bold text-indigo underline" href="{{ url('/politique-de-confidentialite') }}" target="_blank" rel="noopener">politique de confidentialité</a> et j’accepte que BESYP enregistre ces informations pour traiter ma demande. <span class="text-violet" aria-hidden="true">*</span><span class="sr-only">(obligatoire)</span></span></label>
  <p class="fm-hint" id="{{ $id }}-info">Vos informations sont enregistrées de façon chiffrée, ne sont jamais publiées ni vendues, et sont conservées tant que votre demande est active. Vous pouvez demander leur accès ou leur suppression à tout moment : contact@beninsynergieplus.org.</p>
  @if ($err)<p class="fm-err" id="{{ $id }}-err">{{ $err }}</p>@endif
</div>
