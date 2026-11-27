{{--
    Buka:  $dispatch('open-modal', 'nama')  atau  $dispatch('open-modal', { name: 'nama', ...data })
    Tutup: $dispatch('close-modal', 'nama')
--}}
@props([
    'name',
    'title' => null,
    'description' => null,
    'maxWidth' => 'lg',
    'show' => false,
    'icon' => null,
    'iconTone' => 'primary',
])

@php
    $widths = [
        'sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl', '3xl' => 'sm:max-w-3xl',
    ];
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600',
        'danger' => 'bg-red-50 text-danger',
        'ai' => 'bg-ai-50 text-ai-600',
        'warning' => 'bg-amber-50 text-warning',
    ];
@endphp

<div
    x-data="{ show: @js((bool) $show) }"
    x-on:open-modal.window="if ($event.detail === @js($name) || $event.detail?.name === @js($name)) show = true"
    x-on:close-modal.window="if (! $event.detail || $event.detail === @js($name)) show = false"
    x-on:keydown.escape.window="show = false"
    x-effect="document.body.classList.toggle('overflow-hidden', show)"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div x-show="show" x-transition.opacity.duration.200ms class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]" x-on:click="show = false"></div>

    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <div
            x-show="show"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            {{ $attributes->merge(['class' => 'relative w-full rounded-2xl bg-white shadow-xl '.($widths[$maxWidth] ?? $widths['lg'])]) }}
        >
            @if ($title)
                <div class="flex items-start gap-3 px-6 pt-6">
                    @if ($icon)
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $tones[$iconTone] ?? $tones['primary'] }}">
                            @svg('lucide-'.$icon, 'h-5 w-5')
                        </span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                        @if ($description)
                            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
                        @endif
                    </div>
                    <button type="button" x-on:click="show = false" class="-mr-2 -mt-2 rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                        @svg('lucide-x', 'h-5 w-5')
                    </button>
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>
