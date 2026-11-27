@props([
    'align' => 'right',
    'width' => 'w-48',
    'contentClasses' => 'py-1',
])

@php
    $alignment = match ($align) {
        'left' => 'left-0 origin-top-left',
        'top' => 'bottom-full mb-2 left-0 origin-bottom-left',
        default => 'right-0 origin-top-right',
    };
@endphp

<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" {{ $attributes }}>
    <div x-on:click="open = ! open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-40 {{ $align === 'top' ? '' : 'mt-2' }} {{ $width }} {{ $alignment }} rounded-xl border border-slate-200 bg-white shadow-lg {{ $contentClasses }}"
    >
        {{ $content }}
    </div>
</div>
