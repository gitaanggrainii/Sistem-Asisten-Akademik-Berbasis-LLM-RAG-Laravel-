{{--
    Form tambah/edit tugas.
    Variabel: $task (Task, bisa baru), $courses, $taskDocuments, $readyStatus, $statuses, $extractedFields
--}}
@php
    $isEdit = $task->exists;
    $initial = [
        'deliverables' => array_values(old('deliverables', $task->deliverables ?? [])),
        'criteria' => array_values(old('criteria', $task->criteria ?? [])),
        'subtasks' => array_values(old('subtasks', $task->relationLoaded('subtasks')
            ? $task->subtasks->map(fn ($s) => ['id' => $s->id, 'title' => $s->title, 'estimated_hours' => $s->estimated_hours])->all()
            : [])),
    ];
    $ai = fn (string $field) => in_array($field, $extractedFields, true);
    $selectedDocument = old('document_id', old('source_document_id', $task->source_document_id ?? request('document_id')));
@endphp

{{-- Kotak AI: isi otomatis dari dokumen soal --}}
<x-ui.ai-box title="Isi otomatis dari dokumen" label="Fitur AI" class="mb-6">
    <p class="text-slate-600">Pilih dokumen soal tugas yang sudah diproses. AI akan mengekstrak judul, deadline, deliverable, kriteria penilaian, dan usulan subtugas.</p>

    <form method="POST" action="{{ route('mahasiswa.tasks.extract') }}" class="mt-3 flex flex-col gap-2 sm:flex-row" x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf
        <select name="document_id" class="form-control flex-1 border-ai-100 focus:border-ai-600 focus:ring-ai-600 @error('document_id') form-control-error @enderror" aria-label="Dokumen soal tugas">
            <option value="">Pilih dokumen soal tugas…</option>
            @foreach ($taskDocuments as $doc)
                <option value="{{ $doc->id }}" @selected($selectedDocument == $doc->id) @disabled($doc->status !== $readyStatus)>
                    {{ $doc->title }}{{ $doc->course ? ' — '.$doc->course->name : '' }}{{ $doc->status !== $readyStatus ? ' ('.$doc->status->label().')' : '' }}
                </option>
            @endforeach
        </select>
        <x-ui.button type="submit" variant="ai" icon="wand-sparkles" x-bind:disabled="loading">
            <span x-text="loading ? 'Mengekstrak…' : 'Ekstrak'"></span>
        </x-ui.button>
    </form>
    @error('document_id')<p class="form-error">{{ $message }}</p>@enderror
    @if ($taskDocuments->isEmpty())
        <p class="mt-2 text-xs text-slate-500">Belum ada dokumen bertipe soal tugas. <a href="{{ route('mahasiswa.documents.index', ['upload' => 1]) }}" class="font-semibold text-ai-700 underline">Unggah dokumen</a>.</p>
    @endif
</x-ui.ai-box>

<form method="POST" action="{{ $isEdit ? route('mahasiswa.tasks.update', $task) : route('mahasiswa.tasks.store') }}"
      x-data="taskForm(@js($initial))" x-on:submit="submitting = true">
    @csrf
    @if ($isEdit) @method('PUT') @endif
    <input type="hidden" name="source_document_id" value="{{ old('source_document_id', $task->source_document_id) }}">

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Informasi tugas" icon="file-pen-line">
                <div class="space-y-4">
                    <div>
                        <label for="title" class="form-label">Judul tugas <span class="text-danger">*</span>
                            @if ($ai('title'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                        </label>
                        <input id="title" name="title" type="text" value="{{ old('title', $task->title) }}" required
                               class="form-control @if ($ai('title')) border-ai-100 bg-ai-50/60 @endif @error('title') form-control-error @enderror" placeholder="mis. Laporan Praktikum Modul 3">
                        @error('title')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select label="Mata kuliah" name="course_id" placeholder="Tanpa mata kuliah"
                                     :options="$courses->pluck('name', 'id')" :selected="$task->course_id" />
                        <x-ui.select label="Status" name="status" required
                                     :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :selected="$task->status" />
                    </div>

                    <div>
                        <label for="description" class="form-label">Deskripsi
                            @if ($ai('description'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                        </label>
                        <textarea id="description" name="description" rows="4" class="form-control @if ($ai('description')) border-ai-100 bg-ai-50/60 @endif @error('description') form-control-error @enderror"
                                  placeholder="Ringkasan soal / instruksi tugas">{{ old('description', $task->description) }}</textarea>
                        @error('description')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-ui.card>

            {{-- Deliverable & kriteria --}}
            <x-ui.card title="Deliverable & kriteria penilaian" icon="clipboard-list">
                <div class="space-y-6">
                    <div>
                        <label class="form-label">Deliverable
                            @if ($ai('deliverables'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                        </label>
                        <div class="flex min-h-[44px] flex-wrap items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-1.5 shadow-sm focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 @if ($ai('deliverables')) border-ai-100 bg-ai-50/60 @endif">
                            <template x-for="(item, i) in deliverables" :key="i">
                                <span class="inline-flex items-center gap-1 rounded-md bg-primary-50 py-1 pl-2 pr-1 text-xs font-medium text-primary-700 ring-1 ring-primary-100">
                                    <span x-text="item"></span>
                                    <input type="hidden" name="deliverables[]" :value="item">
                                    <button type="button" x-on:click="deliverables.splice(i, 1)" class="rounded p-0.5 hover:bg-primary-100" aria-label="Hapus">@svg('lucide-x', 'h-3 w-3')</button>
                                </span>
                            </template>
                            <input type="text" x-model="tagDraft" x-on:keydown.enter.prevent="addTag()" x-on:keydown.comma.prevent="addTag()" x-on:blur="addTag()"
                                   x-on:keydown.backspace="if (! tagDraft && deliverables.length) deliverables.pop()"
                                   class="min-w-[10rem] flex-1 border-0 bg-transparent p-1 text-sm focus:ring-0" placeholder="Ketik lalu tekan Enter…">
                        </div>
                        <p class="form-hint">Contoh: Laporan PDF, Kode sumber, Slide presentasi.</p>
                        @error('deliverables.*')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label class="form-label mb-0">Kriteria penilaian
                                @if ($ai('criteria'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                            </label>
                            <button type="button" x-on:click="criteria.push('')" class="inline-flex items-center gap-1 text-sm font-semibold text-primary-600 hover:text-primary-700">@svg('lucide-plus', 'h-4 w-4') Tambah</button>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(item, i) in criteria" :key="i">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 text-center text-xs font-semibold text-slate-400" x-text="i + 1"></span>
                                    <input type="text" name="criteria[]" x-model="criteria[i]" class="form-control form-control-sm" placeholder="mis. Ketepatan analisis (30%)">
                                    <button type="button" x-on:click="criteria.splice(i, 1)" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus kriteria">@svg('lucide-trash-2', 'h-4 w-4')</button>
                                </div>
                            </template>
                            <p x-show="criteria.length === 0" class="rounded-lg border border-dashed border-slate-300 px-3 py-3 text-center text-sm text-slate-500">Belum ada kriteria.</p>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- Subtugas --}}
            <x-ui.card title="Subtugas" description="Pecah tugas menjadi langkah kecil agar mudah dijadwalkan." icon="list-todo">
                <x-slot:actions>
                    <x-ui.button variant="secondary" size="sm" icon="plus" x-on:click="addSubtask()">Tambah</x-ui.button>
                </x-slot:actions>

                <div class="space-y-2">
                    <template x-for="(s, i) in subtasks" :key="s._key">
                        <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/60 p-2">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-white text-xs font-semibold text-slate-500 ring-1 ring-slate-200" x-text="i + 1"></span>
                            <input type="hidden" :name="`subtasks[${i}][id]`" :value="s.id ?? ''">
                            <input type="text" :name="`subtasks[${i}][title]`" x-model="s.title" class="form-control form-control-sm flex-1" placeholder="Judul subtugas">
                            <div class="relative w-28 shrink-0">
                                <input type="number" step="0.5" min="0" :name="`subtasks[${i}][estimated_hours]`" x-model="s.estimated_hours" class="form-control form-control-sm pr-9" placeholder="0">
                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-slate-400">jam</span>
                            </div>
                            <button type="button" x-on:click="subtasks.splice(i, 1)" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus subtugas">@svg('lucide-trash-2', 'h-4 w-4')</button>
                        </div>
                    </template>
                    <div x-show="subtasks.length === 0" class="rounded-lg border border-dashed border-slate-300">
                        <x-ui.empty-state compact icon="list-todo" title="Belum ada subtugas" description="Tambahkan langkah-langkah pengerjaan.">
                            <x-ui.button size="sm" variant="secondary" icon="plus" x-on:click="addSubtask()">Tambah Subtugas</x-ui.button>
                        </x-ui.empty-state>
                    </div>
                    <p x-show="subtasks.length > 0" class="pt-1 text-right text-xs text-slate-500">Total estimasi: <span class="font-semibold text-slate-700" x-text="totalHours() + ' jam'"></span></p>
                    @error('subtasks.*.title')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Tenggat & bobot" icon="calendar-clock" icon-tone="danger" class="lg:sticky lg:top-24">
                <div class="space-y-4">
                    <div>
                        <label class="form-label">Deadline <span class="text-danger">*</span>
                            @if ($ai('deadline_date'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                        </label>
                        <div class="grid grid-cols-5 gap-2">
                            <input type="date" name="deadline_date" value="{{ old('deadline_date', $task->deadline?->format('Y-m-d')) }}" required
                                   class="form-control col-span-3 @if ($ai('deadline_date')) border-ai-100 bg-ai-50/60 @endif @error('deadline_date') form-control-error @enderror" aria-label="Tanggal deadline">
                            <input type="time" name="deadline_time" value="{{ old('deadline_time', $task->deadline?->format('H:i') ?? '23:59') }}" required
                                   class="form-control col-span-2 @error('deadline_time') form-control-error @enderror" aria-label="Jam deadline">
                        </div>
                        @error('deadline_date')<p class="form-error">{{ $message }}</p>@enderror
                        @error('deadline_time')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="weight" class="form-label">Bobot
                                @if ($ai('weight'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                            </label>
                            <div class="relative">
                                <input id="weight" type="number" name="weight" min="0" max="100" value="{{ old('weight', $task->weight) }}" class="form-control pr-8 @error('weight') form-control-error @enderror" placeholder="20">
                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">%</span>
                            </div>
                            @error('weight')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="estimated_hours" class="form-label">Estimasi
                                @if ($ai('estimated_hours'))<x-ui.badge variant="ai" size="xs" icon="sparkles" class="ml-1">AI</x-ui.badge>@endif
                            </label>
                            <div class="relative">
                                <input id="estimated_hours" type="number" step="0.5" min="0" name="estimated_hours" value="{{ old('estimated_hours', $task->estimated_hours) }}" class="form-control pr-10 @error('estimated_hours') form-control-error @enderror" placeholder="8">
                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">jam</span>
                            </div>
                            @error('estimated_hours')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <p class="rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                        Bobot dan estimasi dipakai untuk menghitung <b>skor prioritas</b> (50% deadline, 30% bobot, 20% beban).
                    </p>
                </div>

                <x-slot:footer>
                    <div class="flex gap-2">
                        <x-ui.button :href="$isEdit ? route('mahasiswa.tasks.show', $task) : route('mahasiswa.tasks.index')" variant="secondary" class="flex-1">Batal</x-ui.button>
                        <x-ui.button type="submit" icon="check" class="flex-1" x-bind:disabled="submitting">
                            <span x-text="submitting ? 'Menyimpan…' : 'Simpan'"></span>
                        </x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </div>
</form>

@push('scripts')
    <script>
        function taskForm(initial) {
            let key = 0;
            const withKey = (row) => ({ ...row, _key: ++key });

            return {
                deliverables: initial.deliverables || [],
                criteria: initial.criteria || [],
                subtasks: (initial.subtasks || []).map(withKey),
                tagDraft: '',
                submitting: false,
                addTag() {
                    const value = this.tagDraft.trim().replace(/,$/, '');
                    if (value && !this.deliverables.includes(value)) this.deliverables.push(value);
                    this.tagDraft = '';
                },
                addSubtask() {
                    this.subtasks.push(withKey({ id: null, title: '', estimated_hours: '' }));
                },
                totalHours() {
                    return this.subtasks.reduce((sum, s) => sum + (parseFloat(s.estimated_hours) || 0), 0).toLocaleString('id-ID');
                },
            };
        }
    </script>
@endpush
