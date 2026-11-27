@props(['flush' => false])

<div {{ $attributes->class([
    'overflow-hidden bg-white',
    'rounded-xl border border-slate-200 shadow-sm' => ! $flush,
]) }}>
    <div class="scrollbar-thin overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            @isset($head)
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    {{ $head }}
                </thead>
            @endisset
            <tbody class="divide-y divide-slate-100 text-slate-700">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="border-t border-slate-200 px-4 py-3">{{ $footer }}</div>
    @endisset
</div>
