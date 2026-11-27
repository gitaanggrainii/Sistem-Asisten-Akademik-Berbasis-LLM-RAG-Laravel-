{{-- Satu bubble pesan chat. Dipakai di Asisten Belajar & chat mini di detail tugas. --}}
@if ($message->isAssistant())
    <div class="flex items-start gap-3">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ai-600 text-white shadow-sm">@svg('lucide-sparkles', 'h-4 w-4')</span>
        <div class="min-w-0 max-w-[85%] sm:max-w-[75%]">
            <div class="rounded-2xl rounded-tl-md border border-ai-100 bg-ai-50 px-4 py-3">
                <div class="mb-1.5 flex items-center gap-2">
                    <span class="text-xs font-semibold text-ai-700">Asisten</span>
                    <span class="rounded-full bg-white px-1.5 py-px text-[10px] font-medium text-ai-700 ring-1 ring-ai-100">Dibuat oleh AI</span>
                </div>
                <div class="prose-chat text-sm leading-relaxed text-slate-700">
                    {!! Str::markdown($message->content, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
                </div>
            </div>
            @if (! empty($message->sources))
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <span class="py-1 text-[11px] font-medium text-slate-400">Sumber:</span>
                    @foreach ($message->sources as $source)
                        <x-ui.source-chip :title="$source['title'] ?? 'Dokumen'" :page="$source['page'] ?? null"
                                          :href="isset($source['document_id']) ? route('mahasiswa.documents.show', $source['document_id']) : null" />
                    @endforeach
                </div>
            @endif
            <p class="mt-1 pl-1 text-[11px] text-slate-400">{{ $message->created_at->translatedFormat('d M, H.i') }}</p>
        </div>
    </div>
@else
    <div class="flex justify-end">
        <div class="max-w-[85%] sm:max-w-[75%]">
            <div class="whitespace-pre-line rounded-2xl rounded-tr-md bg-primary-600 px-4 py-2.5 text-sm leading-relaxed text-white">{{ $message->content }}</div>
            <p class="mt-1 pr-1 text-right text-[11px] text-slate-400">{{ $message->created_at->translatedFormat('d M, H.i') }}</p>
        </div>
    </div>
@endif
