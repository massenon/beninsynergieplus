@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'help' => null, 'required' => true, 'value' => null, 'inputmode' => null])
<div class="mb-4">
    <label class="field-label" for="{{ $name }}">{{ $label }}</label>
    <input class="field-input" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @required($required)
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @if ($help)<p class="field-help">{{ $help }}</p>@endif
    @error($name)<p class="field-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>@enderror
</div>
