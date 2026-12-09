@props(['form', 'summary' => true])
{{-- Champs communs des formulaires publics : jeton signé (ADR-46), leurres et délai (honeypot), résumé d'erreurs. Aucune session. --}}
@php($fs = app(\App\Services\Forms\FormState::class))
<input type="hidden" name="_form_token" value="{{ \App\Services\Forms\FormToken::issue($form) }}">
<x-honeypot />
@if ($summary && $fs->failed($form))
<div class="fm-errors" id="fm-errors-{{ $form }}" role="alert" tabindex="-1" data-fm-errors>
  <p class="fm-errors__title">Le formulaire contient {{ $fs->errors->count() > 1 ? $fs->errors->count().' erreurs' : 'une erreur' }}.</p>
  <ul>
    @foreach ($fs->errors->messages() as $field => $messages)
      <li>@if ($field === 'form'){{ $messages[0] }}@else<a href="#{{ $form }}-{{ str_replace('.', '-', $field) }}">{{ $messages[0] }}</a>@endif</li>
    @endforeach
  </ul>
</div>
@endif
