{{-- Wadah untuk SEMUA konten hasil AI (warna teal "ai"). --}}
@props([
    'title' => null,
    'label' => 'Dibuat oleh AI',
    'compact' => false,
])

<div {{ $attributes->class([
    'rounded-xl border border-ai-100 bg-ai-50',
    'p-4' => ! $compact,
    'px-3 py-2.5' => $compact,
]) }}>
    <div @class(['flex items-center justify-between gap-2', 'mb-2.5' => trim($slot) !== '' || $title])>
        <div class="flex min-w-0 items-center gap-2 text-ai-700">
            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-md bg-white ring-1 ring-ai-100">
                @svg('lucide-sparkles', 'h-3.5 w-3.5')
            </span>
            @if ($title)
                <span class="truncate text-sm font-semibold">{{ $title }}</span>
            @endif
        </div>
        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-white px-2 py-0.5 text-[11px] font-medium text-ai-700 ring-1 ring-ai-100">
            {{ $label }}
        </span>
    </div>

    <div class="text-sm leading-relaxed text-slate-700">
        {{ $slot }}
    </div>

    @isset($actions)
        <div class="mt-3 flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
