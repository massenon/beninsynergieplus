@props(['form', 'name', 'label', 'type' => 'text', 'required' => false, 'autocomplete' => null, 'textarea' => false, 'rows' => 4, 'max' => null, 'inputmode' => null, 'hint' => null, 'class' => ''])
@php
    $fs = app(\App\Services\Forms\FormState::class);
    $id = $form.'-'.$name;
    $err = $fs->failed($form) ? $fs->error($name) : null;
    $desc = trim(($hint ? $id.'-hint ' : '').($err ? $id.'-err' : ''));
@endphp
<div class="field {{ $class }}">
  <label for="{{ $id }}">{{ $label }}@if ($required) <span class="text-violet" aria-hidden="true">*</span><span class="sr-only">(obligatoire)</span>@endif</label>
  @if ($textarea)
    <textarea class="input" id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($max) maxlength="{{ $max }}" @endif @required($required) @if ($desc) aria-describedby="{{ $desc }}" @endif @if ($err) aria-invalid="true" @endif>{{ $fs->old($name) }}</textarea>
  @else
    <input class="input" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $fs->old($name) }}" @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif @if ($inputmode) inputmode="{{ $inputmode }}" @endif @if ($max) maxlength="{{ $max }}" @endif @required($required) @if ($desc) aria-describedby="{{ $desc }}" @endif @if ($err) aria-invalid="true" @endif>
  @endif
  @if ($hint)<p class="fm-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
  @if ($err)<p class="fm-err" id="{{ $id }}-err">{{ $err }}</p>@endif
</div>
