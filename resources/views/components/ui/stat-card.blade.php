@props([
    'label',
    'value',
    'icon' => null,
    'tone' => 'primary',
    'hint' => null,
])

@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600',
        'success' => 'bg-green-50 text-success',
        'warning' => 'bg-amber-50 text-warning',
        'danger' => 'bg-red-50 text-danger',
        'info' => 'bg-blue-50 text-info',
        'ai' => 'bg-ai-50 text-ai-600',
        'accent' => 'bg-accent-100 text-amber-700',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
        </div>
        @if ($icon)
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg {{ $tones[$tone] ?? $tones['primary'] }}">
                @svg('lucide-'.$icon, 'h-5 w-5')
            </span>
        @endif
    </div>
    @if ($hint || trim($slot) !== '')
        <div class="mt-3 text-xs text-slate-500">{{ $hint }}{{ $slot }}</div>
    @endif
</div>
