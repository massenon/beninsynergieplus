@props(['name', 'label', 'type' => 'text', 'help' => null, 'required' => true, 'errorKey' => null, 'fid' => null])
@php
    $key = $errorKey ?? $name;
    $id = $fid ?? 'f-'.str_replace(['.', '_'], '-', $name);
    $described = trim(($help ? "$id-help " : '').($errors->has($key) ? "$id-error" : ''));
@endphp
<div class="mb-4">
    <label class="field-label" for="{{ $id }}">{{ $label }}@if ($required) <span class="font-normal text-muted">(obligatoire)</span>@endif</label>
    <input class="field-input" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @required($required)
        @if ($described !== '') aria-describedby="{{ $described }}" @endif
        @if ($errors->has($key)) aria-invalid="true" @endif
        {{ $attributes }}>
    @if ($help)<p class="field-help" id="{{ $id }}-help">{{ $help }}</p>@endif
    @error($key)<p class="field-error" id="{{ $id }}-error" role="alert">{{ $message }}</p>@enderror
</div>
