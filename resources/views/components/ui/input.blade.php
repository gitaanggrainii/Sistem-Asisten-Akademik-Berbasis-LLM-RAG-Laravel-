@props([
    'label' => null,
    'name',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
    'icon' => null,
    'required' => false,
])

@php
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $id = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $hasError = $errors->has($errorKey);
    $isPassword = $type === 'password';
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    <div class="relative" @if ($isPassword) x-data="{ show: false }" @endif>
        @if ($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                @svg('lucide-'.$icon, 'h-4 w-4')
            </span>
        @endif

        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($isPassword) x-bind:type="show ? 'text' : 'password'" @endif
            @unless ($isPassword) value="{{ old($errorKey, $value) }}" @endunless
            @required($required)
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except('class')->class([
                'form-control',
                'pl-9' => $icon,
                'pr-10' => $isPassword,
                'form-control-error' => $hasError,
            ]) }}
        >

        @if ($isPassword)
            <button type="button" x-on:click="show = !show"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600"
                    x-bind:aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                <span x-show="!show">@svg('lucide-eye', 'h-4 w-4')</span>
                <span x-show="show" x-cloak>@svg('lucide-eye-off', 'h-4 w-4')</span>
            </button>
        @endif
    </div>

    @error($errorKey)
        <p id="{{ $id }}-error" class="form-error">{{ $message }}</p>
    @else
        @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @enderror
</div>
