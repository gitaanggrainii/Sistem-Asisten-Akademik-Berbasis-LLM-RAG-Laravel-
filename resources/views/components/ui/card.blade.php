@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'iconTone' => 'primary',
    'padding' => true,
])

@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600',
        'ai' => 'bg-ai-50 text-ai-600',
        'accent' => 'bg-accent-100 text-amber-700',
        'success' => 'bg-green-50 text-success',
        'danger' => 'bg-red-50 text-danger',
        'neutral' => 'bg-slate-100 text-slate-600',
    ];
@endphp

<section {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div class="flex min-w-0 items-start gap-3">
                @if ($icon)
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg {{ $tones[$iconTone] ?? $tones['primary'] }}">
                        @svg('lucide-'.$icon, 'h-[18px] w-[18px]')
                    </span>
                @endif
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="border-t border-slate-100 px-5 py-3">{{ $footer }}</footer>
    @endisset
</section>
