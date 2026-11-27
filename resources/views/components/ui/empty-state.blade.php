@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
    'compact' => false,
])

<div {{ $attributes->class([
    'flex flex-col items-center justify-center text-center',
    'px-6 py-12' => ! $compact,
    'px-4 py-8' => $compact,
]) }}>
    <span @class([
        'grid place-items-center rounded-full bg-slate-100 text-slate-400 ring-8 ring-slate-50',
        'h-14 w-14' => ! $compact,
        'h-11 w-11' => $compact,
    ])>
        @svg('lucide-'.$icon, $compact ? 'h-5 w-5' : 'h-6 w-6')
    </span>
    <h3 class="mt-4 text-sm font-semibold text-slate-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
