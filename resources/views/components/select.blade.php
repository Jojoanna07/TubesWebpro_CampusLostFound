@props(['label', 'name', 'options' => [], 'placeholder' => 'Pilih', 'selected' => null, 'hint' => null])
<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
            {{ $attributes->class(['input select', 'input-error' => $errors->has($name)]) }}>
        @if ($placeholder !== false)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            @php $v = is_int($value) ? $text : $value; @endphp
            <option value="{{ $v }}" @selected(old($name, $selected ?? request($name)) == $v)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p id="{{ $name }}-error" class="field-error">{{ $message }}</p>@enderror
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
</div>
