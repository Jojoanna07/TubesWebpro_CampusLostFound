@props(['label', 'name', 'type' => 'text', 'placeholder' => '', 'required' => true, 'hint' => null, 'optional' => false])
<div>
    <label for="{{ $name }}" class="label">{{ $label }}@if ($optional) <span class="font-normal text-muted">· Opsional</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" placeholder="{{ $placeholder }}"
           value="{{ $type === 'password' ? '' : old($name, $attributes->get('value')) }}" @required($required)
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           {{ $attributes->except('value')->class(['input', 'input-error' => $errors->has($name)]) }}>
    @error($name)<p id="{{ $name }}-error" class="field-error">{{ $message }}</p>@enderror
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
</div>
