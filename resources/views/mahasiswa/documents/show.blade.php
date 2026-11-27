<x-app-layout :title="$document->title">
    <div class="mb-5">
        <a href="{{ route('mahasiswa.documents.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            @svg('lucide-arrow-left', 'h-4 w-4') Kembali ke Dokumen
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :padding="false">
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-red-50 text-red-500">@svg('lucide-file-text', 'h-7 w-7')</span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :variant="$document->type->badge()">{{ $document->type->label() }}</x-ui.badge>
                            <x-ui.badge :variant="$document->status->badge()" dot>{{ $document->status->label() }}</x-ui.badge>
                        </div>
                        <h2 class="mt-2 text-lg font-semibold text-slate-900">{{ $document->title }}</h2>
                        <p class="mt-0.5 truncate text-sm text-slate-500">{{ $document->original_name }}</p>
                    </div>
                    <div class="flex gap-2">
                        <x-ui.button :href="route('mahasiswa.documents.download', $document)" variant="secondary" icon="download">Unduh</x-ui.button>
                    </div>
                </div>

                @if ($document->status === \App\Enums\DocumentStatus::Gagal)
                    <div class="px-5 pb-5">
                        <x-ui.alert variant="danger" title="Dokumen gagal diproses">{{ $document->error_message ?? 'Terjadi kesalahan saat memproses dokumen.' }}</x-ui.alert>
                    </div>
                @elseif (in_array($document->status, [\App\Enums\DocumentStatus::Menunggu, \App\Enums\DocumentStatus::Diproses]))
                    <div class="px-5 pb-5">
                        <x-ui.alert variant="ai" icon="loader-circle">Dokumen sedang diproses AI. Kamu bisa menanyakannya ke asisten setelah statusnya <b>Siap</b>.</x-ui.alert>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Pratinjau" icon="eye" icon-tone="neutral">
                @if ($fileExists)
                    <iframe src="{{ route('mahasiswa.documents.download', $document) }}#view=FitH" class="h-[70vh] w-full rounded-lg border border-slate-200" title="Pratinjau {{ $document->title }}"></iframe>
                @else
                    <x-ui.empty-state compact icon="file-x" title="Pratinjau tidak tersedia" description="File asli tidak ditemukan di penyimpanan. Data contoh dari seeder tidak menyertakan file PDF." />
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Informasi" icon="info" icon-tone="neutral">
                <dl class="space-y-3 text-sm">
                    @foreach ([
                        'Mata kuliah' => null,
                        'Ukuran' => $document->formatted_size,
                        'Jumlah halaman' => $document->pages ? $document->pages.' halaman' : '—',
                        'Diunggah' => $document->created_at->translatedFormat('d F Y, H.i'),
                        'Selesai diproses' => $document->processed_at?->translatedFormat('d F Y, H.i') ?? '—',
                    ] as $label => $value)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="text-right font-medium text-slate-900">
                                @if ($label === 'Mata kuliah')
                                    <x-ui.course-label :course="$document->course" />
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            @if ($document->status === \App\Enums\DocumentStatus::Siap)
                <x-ui.ai-box title="Siap ditanyakan" label="AI">
                    Dokumen ini sudah diindeks. Tanyakan isinya ke Asisten Belajar.
                    <x-slot:actions>
                        <x-ui.button :href="route('mahasiswa.assistant.index', ['course_id' => $document->course_id])" variant="ai" size="sm" icon="sparkles">Tanya Asisten</x-ui.button>
                        @if ($document->type === \App\Enums\DocumentType::Tugas)
                            <x-ui.button :href="route('mahasiswa.tasks.create', ['document_id' => $document->id])" variant="ai-soft" size="sm" icon="wand-sparkles">Buat Tugas</x-ui.button>
                        @endif
                    </x-slot:actions>
                </x-ui.ai-box>
            @endif

            @if ($document->tasks->isNotEmpty())
                <x-ui.card title="Tugas dari dokumen ini" icon="list-checks">
                    <ul class="space-y-2">
                        @foreach ($document->tasks as $task)
                            <li>
                                <a href="{{ route('mahasiswa.tasks.show', $task) }}" class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50">
                                    <span class="truncate font-medium text-slate-700">{{ $task->title }}</span>
                                    @svg('lucide-chevron-right', 'h-4 w-4 shrink-0 text-slate-300')
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-app-layout>
