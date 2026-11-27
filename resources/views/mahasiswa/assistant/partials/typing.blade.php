{{-- Pesan user yang sedang dikirim + indikator "Asisten sedang mengetik". Tampil saat sending = true. --}}
<template x-if="sending">
    <div class="space-y-5">
        <div class="flex justify-end">
            <div class="max-w-[85%] whitespace-pre-line rounded-2xl rounded-tr-md bg-primary-600 px-4 py-2.5 text-sm text-white opacity-80 sm:max-w-[75%]" x-text="pending"></div>
        </div>
        <div class="flex items-start gap-3">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ai-600 text-white">@svg('lucide-sparkles', 'h-4 w-4')</span>
            <div class="rounded-2xl rounded-tl-md border border-ai-100 bg-ai-50 px-4 py-3">
                <div class="flex items-center gap-2">
                    <span class="flex gap-1">
                        <span class="h-2 w-2 animate-bounce rounded-full bg-ai-600 [animation-delay:-0.3s]"></span>
                        <span class="h-2 w-2 animate-bounce rounded-full bg-ai-600 [animation-delay:-0.15s]"></span>
                        <span class="h-2 w-2 animate-bounce rounded-full bg-ai-600"></span>
                    </span>
                    <span class="text-xs font-medium text-ai-700">Asisten sedang mengetik…</span>
                </div>
            </div>
        </div>
    </div>
</template>
