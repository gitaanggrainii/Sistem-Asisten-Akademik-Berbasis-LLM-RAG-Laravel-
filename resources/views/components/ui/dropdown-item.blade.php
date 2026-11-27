@props([
    'href' => null,
    'icon' => null,
    'danger' => false,
    'type' => 'button',
])

@php
    $classes = 'flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm transition '
        .($danger ? 'text-red-600 hover:bg-red-50' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) @svg('lucide-'.$icon, 'h-4 w-4 shrink-0 opacity-70') @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) @svg('lucide-'.$icon, 'h-4 w-4 shrink-0 opacity-70') @endif
        {{ $slot }}
    </button>
@endif
