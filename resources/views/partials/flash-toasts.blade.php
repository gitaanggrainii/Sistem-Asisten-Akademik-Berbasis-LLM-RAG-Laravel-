{{-- Toast flash message (success / info / warning / error) di pojok kanan atas. --}}
@php
    $initialToasts = collect(['success', 'info', 'warning', 'error'])
        ->filter(fn ($type) => session()->has($type))
        ->map(fn ($type) => ['type' => $type, 'message' => session($type)])
        ->values();
@endphp

<div
    x-data="toastList(@js($initialToasts))"
    x-on:toast.window="push($event.detail)"
    class="pointer-events-none fixed inset-x-0 top-0 z-[60] flex flex-col items-end gap-2 p-4 sm:left-auto sm:right-0 sm:top-2 sm:w-96"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="toast.visible"
            x-transition:enter="transform ease-out duration-300"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-lg"
            role="status"
        >
            <span class="mt-0.5 shrink-0"
                  :class="{
                    'text-success': toast.type === 'success',
                    'text-info': toast.type === 'info',
                    'text-warning': toast.type === 'warning',
                    'text-danger': toast.type === 'error',
                  }">
                <template x-if="toast.type === 'success'"><span>@svg('lucide-circle-check', 'h-5 w-5')</span></template>
                <template x-if="toast.type === 'info'"><span>@svg('lucide-info', 'h-5 w-5')</span></template>
                <template x-if="toast.type === 'warning'"><span>@svg('lucide-triangle-alert', 'h-5 w-5')</span></template>
                <template x-if="toast.type === 'error'"><span>@svg('lucide-circle-alert', 'h-5 w-5')</span></template>
            </span>
            <p class="flex-1 text-sm text-slate-700" x-text="toast.message"></p>
            <button type="button" x-on:click="dismiss(toast.id)" class="-m-1 rounded-md p-1 text-slate-400 hover:text-slate-600" aria-label="Tutup">
                @svg('lucide-x', 'h-4 w-4')
            </button>
        </div>
    </template>
</div>
