@props([
    'variant' => 'neutral',
    'icon' => null,
    'dot' => false,
    'size' => 'sm',
])

@php
    $variants = [
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'primary' => 'bg-primary-50 text-primary-700 ring-primary-100',
        'success' => 'bg-green-50 text-green-700 ring-green-200',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'danger' => 'bg-red-50 text-red-700 ring-red-200',
        'info' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'ai' => 'bg-ai-50 text-ai-700 ring-ai-100',
        'accent' => 'bg-accent-100 text-amber-800 ring-amber-200',
        'dark' => 'bg-slate-800 text-white ring-slate-800',
    ];

    $dots = [
        'neutral' => 'bg-slate-400', 'primary' => 'bg-primary-500', 'success' => 'bg-success',
        'warning' => 'bg-warning', 'danger' => 'bg-danger', 'info' => 'bg-info',
        'ai' => 'bg-ai-600', 'accent' => 'bg-accent-500', 'dark' => 'bg-white',
    ];

    $sizes = [
        'xs' => 'gap-1 px-1.5 py-0.5 text-[11px]',
        'sm' => 'gap-1 px-2 py-0.5 text-xs',
        'md' => 'gap-1.5 px-2.5 py-1 text-sm',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center whitespace-nowrap rounded-full font-medium ring-1 ring-inset '.($variants[$variant] ?? $variants['neutral']).' '.($sizes[$size] ?? $sizes['sm'])]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dots[$variant] ?? $dots['neutral'] }}"></span>
    @endif
    @if ($icon) @svg('lucide-'.$icon, 'h-3 w-3') @endif
    {{ $slot }}
</span>
