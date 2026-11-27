@props([
    'label' => null,
    'name',
    'id' => null,
    'value' => null,
    'rows' => 4,
    'hint' => null,
    'required' => false,
])

@php
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $id = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $hasError = $errors->has($errorKey);
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required)
        {{ $attributes->except('class')->class(['form-control', 'form-control-error' => $hasError]) }}>{{ old($errorKey, $value) }}</textarea>

    @error($errorKey)
        <p class="form-error">{{ $message }}</p>
    @else
        @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @enderror
</div>
