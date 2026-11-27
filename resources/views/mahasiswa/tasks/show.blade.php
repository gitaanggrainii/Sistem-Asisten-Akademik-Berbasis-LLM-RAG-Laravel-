<x-app-layout :title="$task->title">
    @include('mahasiswa.assistant.partials.chat-script')

    @php
        $doneCount = $task->subtasks->where('is_done', true)->count();
        $totalSubtasks = $task->subtasks->count();
        $remainingHours = $task->subtasks->where('is_done', false)->sum(fn ($s) => (float) $s->estimated_hours);
    @endphp

    <div class="mb-5">
        <a href="{{ route('mahasiswa.tasks.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            @svg('lucide-arrow-left', 'h-4 w-4') Kembali ke Tugas
        </a>
    </div>

    {{-- Header --}}
    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.course-label :course="$task->course" />
                    <x-ui.priority-badge :task="$task" show-score />
                    @if ($task->is_overdue)
                        <x-ui.badge variant="danger" icon="triangle-alert">Terlambat</x-ui.badge>
                    @endif
                </div>
                <h2 class="mt-3 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $task->title }}</h2>
                <p class="mt-1 text-sm text-slate-500">Deadline {{ $task->deadline->translatedFormat('l, d F Y \p\u\k\u\l H.i') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('mahasiswa.tasks.status', $task) }}">
                    @csrf @method('PATCH')
                    <select name="status" onchange="this.form.submit()" class="form-control form-control-sm w-40 py-2 font-medium" aria-label="Status tugas">
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected($task->status === $s)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </form>
                <x-ui.button :href="route('mahasiswa.tasks.edit', $task)" variant="secondary" size="sm" icon="pencil">Edit</x-ui.button>
                <x-ui.button variant="danger-soft" size="sm" icon="trash-2"
                    x-data x-on:click="$dispatch('open-modal', { name: 'task-delete', title: {{ Js::from($task->title) }}, action: {{ Js::from(route('mahasiswa.tasks.destroy', $task)) }} })">Hapus</x-ui.button>
            </div>
        </div>

        {{-- Hitung mundur --}}
        <div class="mt-5 grid gap-3 border-t border-slate-100 pt-5 sm:grid-cols-3"
             x-data="countdown(@js($task->deadline->toIso8601String()), @js($task->status === \App\Enums\TaskStatus::Selesai))">
            <div @class(['rounded-lg p-3', 'bg-red-50' => $task->is_urgent, 'bg-slate-50' => ! $task->is_urgent])>
                <p class="text-xs font-medium text-slate-500">Sisa waktu</p>
                <p @class(['mt-1 text-lg font-bold tabular-nums', 'text-danger' => $task->is_urgent, 'text-slate-900' => ! $task->is_urgent]) x-text="label">{{ $task->days_left_label }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-xs font-medium text-slate-500">Progres subtugas</p>
                <div class="mt-1.5 flex items-center gap-3">
                    <span class="text-lg font-bold text-slate-900">{{ $task->progress_percent }}%</span>
                    <x-ui.progress :value="$task->progress_percent" class="flex-1" />
                </div>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <p class="text-xs font-medium text-slate-500">Bobot · Estimasi</p>
                <p class="mt-1 text-lg font-bold text-slate-900">
                    {{ $task->weight !== null ? $task->weight.'%' : '—' }}
                    <span class="text-slate-300">·</span>
                    {{ $task->estimated_hours ? rtrim(rtrim((string) $task->estimated_hours, '0'), '.').' jam' : '—' }}
                </p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan --}}
            <x-ui.card title="Ringkasan tugas" icon="file-text">
                <div class="space-y-5 text-sm">
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Deskripsi</h4>
                        <p class="mt-1.5 whitespace-pre-line leading-relaxed text-slate-700">{{ $task->description ?: 'Belum ada deskripsi.' }}</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Deliverable</h4>
                            @if (! empty($task->deliverables))
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($task->deliverables as $item)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-primary-50 px-2 py-1 text-xs font-medium text-primary-700 ring-1 ring-primary-100">@svg('lucide-package', 'h-3 w-3') {{ $item }}</span>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-1.5 text-slate-400">—</p>
                            @endif
                        </div>
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Kriteria penilaian</h4>
                            @if (! empty($task->criteria))
                                <ul class="mt-2 space-y-1.5">
                                    @foreach ($task->criteria as $item)
                                        <li class="flex items-start gap-2 text-slate-700">@svg('lucide-circle-check', 'mt-0.5 h-4 w-4 shrink-0 text-success') {{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-1.5 text-slate-400">—</p>
                            @endif
                        </div>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dokumen sumber</h4>
                        @if ($task->sourceDocument)
                            <a href="{{ route('mahasiswa.documents.show', $task->sourceDocument) }}" class="mt-2 inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:border-primary-200 hover:bg-primary-50/40">
                                @svg('lucide-file-text', 'h-4 w-4 text-red-500') {{ $task->sourceDocument->title }}
                            </a>
                        @else
                            <p class="mt-1.5 text-slate-400">Tugas dibuat manual.</p>
                        @endif
                    </div>
                </div>
            </x-ui.card>

            {{-- Subtugas --}}
            <x-ui.card title="Subtugas" :description="$doneCount.' dari '.$totalSubtasks.' selesai'.($remainingHours > 0 ? ' · sisa ±'.rtrim(rtrim(number_format($remainingHours, 1, ',', ''), '0'), ',').' jam' : '')" icon="list-todo" :padding="false">
                <div class="px-5 pt-4">
                    <x-ui.progress :value="$task->progress_percent" size="md" label />
                </div>

                @if ($task->subtasks->isEmpty())
                    <x-ui.empty-state compact icon="list-todo" title="Belum ada subtugas" description="Pecah tugas menjadi langkah kecil di bawah ini." />
                @else
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($task->subtasks as $subtask)
                            <li class="group flex items-center gap-3 px-5 py-3">
                                <form method="POST" action="{{ route('mahasiswa.subtasks.toggle', $subtask) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" @class([
                                        'grid h-5 w-5 place-items-center rounded-md border-2 transition',
                                        'border-primary-600 bg-primary-600 text-white' => $subtask->is_done,
                                        'border-slate-300 hover:border-primary-500' => ! $subtask->is_done,
                                    ]) aria-label="{{ $subtask->is_done ? 'Tandai belum selesai' : 'Tandai selesai' }}">
                                        @if ($subtask->is_done) @svg('lucide-check', 'h-3.5 w-3.5') @endif
                                    </button>
                                </form>
                                <span @class(['flex-1 text-sm', 'text-slate-400 line-through' => $subtask->is_done, 'text-slate-800' => ! $subtask->is_done])>{{ $subtask->title }}</span>
                                @if ($subtask->estimated_hours)
                                    <span class="shrink-0 text-xs text-slate-500">{{ rtrim(rtrim((string) $subtask->estimated_hours, '0'), '.') }} jam</span>
                                @endif
                                <form method="POST" action="{{ route('mahasiswa.subtasks.destroy', $subtask) }}" class="opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus subtugas">@svg('lucide-trash-2', 'h-4 w-4')</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <x-slot:footer>
                    <form method="POST" action="{{ route('mahasiswa.subtasks.store', $task) }}" class="flex flex-col gap-2 sm:flex-row">
                        @csrf
                        <input type="text" name="title" value="{{ old('title') }}" required placeholder="Tambah subtugas baru…" class="form-control form-control-sm flex-1 @error('title') form-control-error @enderror">
                        <div class="flex gap-2">
                            <div class="relative w-28">
                                <input type="number" step="0.5" min="0" name="estimated_hours" value="{{ old('estimated_hours') }}" placeholder="0" class="form-control form-control-sm pr-9">
                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-slate-400">jam</span>
                            </div>
                            <x-ui.button type="submit" size="sm" icon="plus">Tambah</x-ui.button>
                        </div>
                    </form>
                    @error('title')<p class="form-error">{{ $message }}</p>@enderror
                </x-slot:footer>
            </x-ui.card>

            {{-- Chat mini khusus tugas --}}
            <section id="chat" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white shadow-sm" x-data="chatBox(@js(old('message', '')))">
                <header class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-ai-50 text-ai-600">@svg('lucide-messages-square', 'h-[18px] w-[18px]')</span>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Diskusi tugas dengan Asisten</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Asisten memakai soal tugas & materi MK ini sebagai konteks.</p>
                    </div>
                </header>

                <div x-ref="messages" class="scrollbar-thin max-h-[28rem] space-y-5 overflow-y-auto bg-slate-50/60 px-5 py-5">
                    @if ($chatSession && $chatSession->messages->isNotEmpty())
                        @foreach ($chatSession->messages as $message)
                            @include('mahasiswa.assistant.partials.message', ['message' => $message])
                        @endforeach
                    @else
                        <div x-show="! sending" class="py-4 text-center">
                            <p class="text-sm text-slate-500">Belum ada diskusi. Coba tanyakan:</p>
                            <div class="mt-3 flex flex-wrap justify-center gap-2">
                                @foreach (['Bagaimana cara memulai tugas ini?', 'Apa saja yang dinilai di tugas ini?', 'Jelaskan konsep utama yang dibutuhkan.'] as $q)
                                    <button type="button" x-on:click="ask(@js($q))" class="rounded-full border border-ai-100 bg-white px-3 py-1.5 text-xs font-medium text-ai-700 hover:bg-ai-50">{{ $q }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @include('mahasiswa.assistant.partials.typing')
                </div>

                <div class="border-t border-slate-100 p-3">
                    @include('mahasiswa.assistant.partials.composer', [
                        'formId' => 'task-chat-form',
                        'sessionId' => $chatSession?->id,
                        'taskId' => $task->id,
                        'courseId' => $task->course_id,
                        'placeholder' => 'Tanyakan sesuatu tentang tugas ini…',
                    ])
                </div>
            </section>
        </div>

        <div class="space-y-6">
            {{-- Materi terkait (AI) --}}
            <x-ui.ai-box title="Materi Terkait">
                @if ($relatedError)
                    <x-ui.alert variant="danger" class="bg-white">{{ $relatedError }}</x-ui.alert>
                @elseif (empty($relatedMaterials))
                    <p class="text-slate-600">Belum ada materi relevan. Unggah materi untuk mata kuliah ini agar AI bisa merekomendasikan bagian yang perlu dipelajari.</p>
                @else
                    <p class="mb-3 text-slate-600">Bagian materi yang paling relevan untuk mengerjakan tugas ini:</p>
                    <ul class="space-y-2.5">
                        @foreach ($relatedMaterials as $material)
                            <li class="rounded-lg border border-ai-100 bg-white p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <x-ui.source-chip :title="$material->title" :page="$material->page" :href="route('mahasiswa.documents.show', $material->documentId)" class="border-0 !p-0" />
                                    <span class="shrink-0 text-[11px] font-semibold text-ai-700" title="Skor relevansi">{{ (int) round($material->score * 100) }}%</span>
                                </div>
                                @if ($material->snippet)
                                    <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-slate-500">{{ $material->snippet }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.ai-box>

            {{-- Alasan prioritas --}}
            @if ($task->priority_reason)
                <x-ui.ai-box title="Kenapa prioritas ini?">
                    {{ $task->priority_reason }}
                    <x-slot:actions>
                        <span class="text-[11px] text-slate-500">Diperbarui {{ $task->priority_updated_at?->diffForHumans() }}</span>
                    </x-slot:actions>
                </x-ui.ai-box>
            @endif

            <x-ui.card title="Info" icon="info" icon-tone="neutral">
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd><x-ui.badge :variant="$task->status->badge()" dot>{{ $task->status->label() }}</x-ui.badge></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibuat</dt><dd class="font-medium text-slate-900">{{ $task->created_at->translatedFormat('d M Y') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Diperbarui</dt><dd class="font-medium text-slate-900">{{ $task->updated_at->diffForHumans() }}</dd></div>
                </dl>
            </x-ui.card>
        </div>
    </div>

    @include('mahasiswa.tasks.partials.delete-modal')

    @push('scripts')
        <script>
            function countdown(deadlineIso, done) {
                return {
                    label: '',
                    timer: null,
                    init() {
                        this.tick();
                        if (!done) this.timer = setInterval(() => this.tick(), 30000);
                    },
                    destroy() {
                        clearInterval(this.timer);
                    },
                    tick() {
                        if (done) { this.label = 'Selesai'; return; }
                        let diff = Math.floor((new Date(deadlineIso) - new Date()) / 60000);
                        const late = diff < 0;
                        diff = Math.abs(diff);
                        const d = Math.floor(diff / 1440), h = Math.floor((diff % 1440) / 60), m = diff % 60;
                        const text = d > 0 ? `${d} hari ${h} jam` : (h > 0 ? `${h} jam ${m} menit` : `${m} menit`);
                        this.label = late ? `Lewat ${text}` : text;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
