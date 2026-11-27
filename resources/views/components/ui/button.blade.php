@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconRight' => null,
])

@php
    $variants = [
        'primary' => 'bg-primary-600 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500',
        'secondary' => 'bg-white text-slate-700 shadow-sm ring-1 ring-inset ring-slate-200 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-primary-500',
        'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-primary-500',
        'danger' => 'bg-danger text-white shadow-sm hover:bg-red-700 focus-visible:ring-red-500',
        'danger-soft' => 'bg-red-50 text-red-700 hover:bg-red-100 focus-visible:ring-red-500',
        'ai' => 'bg-ai-600 text-white shadow-sm hover:bg-ai-700 focus-visible:ring-ai-600',
        'ai-soft' => 'bg-white text-ai-700 shadow-sm ring-1 ring-inset ring-ai-100 hover:bg-ai-50 focus-visible:ring-ai-600',
    ];

    $sizes = [
        'xs' => 'gap-1.5 px-2.5 py-1.5 text-xs',
        'sm' => 'gap-1.5 px-3 py-2 text-sm',
        'md' => 'gap-2 px-4 py-2.5 text-sm',
        'lg' => 'gap-2 px-5 py-3 text-base',
        'icon' => 'p-2 text-sm',
    ];

    $iconClass = match ($size) {
        'lg' => 'h-5 w-5',
        'xs' => 'h-3.5 w-3.5',
        default => 'h-4 w-4',
    };

    $classes = 'inline-flex items-center justify-center whitespace-nowrap rounded-lg font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '
        .($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) @svg('lucide-'.$icon, $iconClass.' shrink-0') @endif
        {{ $slot }}
        @if ($iconRight) @svg('lucide-'.$iconRight, $iconClass.' shrink-0') @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) @svg('lucide-'.$icon, $iconClass.' shrink-0') @endif
        {{ $slot }}
        @if ($iconRight) @svg('lucide-'.$iconRight, $iconClass.' shrink-0') @endif
    </button>
@endif
