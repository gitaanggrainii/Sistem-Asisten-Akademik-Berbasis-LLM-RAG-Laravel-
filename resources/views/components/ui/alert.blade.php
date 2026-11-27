@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
    'icon' => null,
])

@php
    $styles = [
        'info' => ['box' => 'border-blue-200 bg-blue-50 text-blue-800', 'icon' => 'info', 'iconColor' => 'text-info'],
        'success' => ['box' => 'border-green-200 bg-green-50 text-green-800', 'icon' => 'circle-check', 'iconColor' => 'text-success'],
        'warning' => ['box' => 'border-amber-200 bg-amber-50 text-amber-800', 'icon' => 'triangle-alert', 'iconColor' => 'text-warning'],
        'danger' => ['box' => 'border-red-200 bg-red-50 text-red-800', 'icon' => 'circle-alert', 'iconColor' => 'text-danger'],
        'ai' => ['box' => 'border-ai-100 bg-ai-50 text-ai-700', 'icon' => 'sparkles', 'iconColor' => 'text-ai-600'],
    ];
    $style = $styles[$variant] ?? $styles['info'];
@endphp

<div
    @if ($dismissible) x-data="{ open: true }" x-show="open" x-transition.opacity @endif
    role="alert"
    {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl border p-4 text-sm '.$style['box']]) }}
>
    <span class="mt-0.5 shrink-0 {{ $style['iconColor'] }}">@svg('lucide-'.($icon ?? $style['icon']), 'h-5 w-5')</span>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['mt-1' => $title, 'opacity-90'])>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" x-on:click="open = false" class="-m-1 h-fit rounded-md p-1 opacity-60 hover:opacity-100" aria-label="Tutup">
            @svg('lucide-x', 'h-4 w-4')
        </button>
    @endif
</div>
