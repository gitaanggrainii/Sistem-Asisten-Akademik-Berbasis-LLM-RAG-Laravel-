@props([
    'label' => null,
    'name',
    'id' => null,
    'options' => null,
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    'required' => false,
])

@php
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $id = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $hasError = $errors->has($errorKey);
    $current = (string) old($errorKey, $selected instanceof \BackedEnum ? $selected->value : $selected);
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    <select id="{{ $id }}" name="{{ $name }}" @required($required)
        {{ $attributes->except('class')->class(['form-control pr-10', 'form-control-error' => $hasError]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if ($options !== null)
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" @selected($current === (string) $value)>{{ $text }}</option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @error($errorKey)
        <p class="form-error">{{ $message }}</p>
    @else
        @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @enderror
</div>
