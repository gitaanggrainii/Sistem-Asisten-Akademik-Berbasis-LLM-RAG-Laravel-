@props([
    'value' => 0,
    'color' => 'bg-primary-600',
    'size' => 'sm',
    'label' => false,
])

@php
    $value = max(0, min(100, (int) $value));
    $height = ['xs' => 'h-1', 'sm' => 'h-1.5', 'md' => 'h-2.5'][$size] ?? 'h-1.5';
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <div class="{{ $height }} w-full overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100">
        <div class="{{ $height }} rounded-full {{ $color }} transition-all duration-500" style="width: {{ $value }}%"></div>
    </div>
    @if ($label)
        <span class="w-9 shrink-0 text-right text-xs font-medium tabular-nums text-slate-600">{{ $value }}%</span>
    @endif
</div>
