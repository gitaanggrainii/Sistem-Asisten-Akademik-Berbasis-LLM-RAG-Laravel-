<x-app-layout title="Dokumen">
    @php
        $openUpload = request()->boolean('upload') || ($errors->any() && old('_form') === 'upload');
        $activeFilters = array_filter($filters);
    @endphp

    <x-ui.page-header description="Materi kuliah dan soal tugas yang kamu unggah. Dokumen berstatus siap bisa ditanyakan ke Asisten Belajar.">
        <x-slot:actions>
            <x-ui.button icon="upload-cloud" x-data x-on:click="$dispatch('open-modal', 'document-upload')">Upload Dokumen</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($processingCount > 0)
        <x-ui.alert variant="ai" class="mb-5" icon="loader-circle">
            {{ $processingCount }} dokumen sedang menunggu atau diproses AI. Status akan berubah menjadi <b>Siap</b> setelah selesai diindeks.
        </x-ui.alert>
    @endif

    {{-- Filter --}}
    <form method="GET" class="mb-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">@svg('lucide-search', 'h-4 w-4')</span>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari judul atau nama file…" class="form-control pl-9">
        </div>
        <select name="course_id" class="form-control sm:w-56" onchange="this.form.submit()" aria-label="Filter mata kuliah">
            <option value="">Semua mata kuliah</option>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected(($filters['course_id'] ?? '') == $course->id)>{{ $course->name }}</option>
            @endforeach
        </select>
        <select name="type" class="form-control sm:w-44" onchange="this.form.submit()" aria-label="Filter jenis">
            <option value="">Semua jenis</option>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <x-ui.button type="submit" variant="secondary" icon="filter">Terapkan</x-ui.button>
            @if ($activeFilters)
                <x-ui.button :href="route('mahasiswa.documents.index')" variant="ghost">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($documents->isEmpty())
        <x-ui.card>
            @if ($hasAny)
                <x-ui.empty-state icon="search-x" title="Tidak ada dokumen yang cocok" description="Coba ubah kata kunci atau filter.">
                    <x-ui.button :href="route('mahasiswa.documents.index')" variant="secondary">Reset filter</x-ui.button>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state icon="file-up" title="Belum ada dokumen" description="Unggah materi kuliah atau soal tugas dalam format PDF untuk mulai belajar bersama AI.">
                    <x-ui.button icon="upload-cloud" x-data x-on:click="$dispatch('open-modal', 'document-upload')">Upload Dokumen</x-ui.button>
                </x-ui.empty-state>
            @endif
        </x-ui.card>
    @else
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="th">Judul</th>
                    <th class="th">Mata Kuliah</th>
                    <th class="th">Jenis</th>
                    <th class="th">Ukuran</th>
                    <th class="th">Status</th>
                    <th class="th">Diunggah</th>
                    <th class="th text-right">Aksi</th>
                </tr>
            </x-slot:head>

            @foreach ($documents as $document)
                <tr class="hover:bg-slate-50/60">
                    <td class="td">
                        <a href="{{ route('mahasiswa.documents.show', $document) }}" class="flex min-w-[14rem] items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-red-50 text-red-500">@svg('lucide-file-text', 'h-[18px] w-[18px]')</span>
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-900 hover:text-primary-600">{{ $document->title }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $document->original_name }}@if ($document->pages) · {{ $document->pages }} hlm.@endif</span>
                            </span>
                        </a>
                    </td>
                    <td class="td"><x-ui.course-label :course="$document->course" /></td>
                    <td class="td"><x-ui.badge :variant="$document->type->badge()">{{ $document->type->label() }}</x-ui.badge></td>
                    <td class="td whitespace-nowrap tabular-nums text-slate-600">{{ $document->formatted_size }}</td>
                    <td class="td">
                        <x-ui.badge :variant="$document->status->badge()" dot :title="$document->error_message">{{ $document->status->label() }}</x-ui.badge>
                    </td>
                    <td class="td whitespace-nowrap text-slate-600" title="{{ $document->created_at->translatedFormat('d F Y H.i') }}">{{ $document->created_at->translatedFormat('d M Y') }}</td>
                    <td class="td">
                        <div class="flex justify-end gap-1">
                            <x-ui.button :href="route('mahasiswa.documents.show', $document)" variant="ghost" size="icon" icon="eye" aria-label="Lihat" title="Lihat" />
                            <x-ui.button variant="ghost" size="icon" icon="trash-2" class="hover:!bg-red-50 hover:!text-danger" aria-label="Hapus" title="Hapus"
                                x-data x-on:click="$dispatch('open-modal', { name: 'document-delete', title: {{ Js::from($document->title) }}, action: {{ Js::from(route('mahasiswa.documents.destroy', $document)) }} })" />
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($documents->hasPages())
                <x-slot:footer>{{ $documents->links() }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif

    {{-- Modal upload --}}
    <x-ui.modal name="document-upload" max-width="xl" :show="$openUpload" title="Upload Dokumen" icon="upload-cloud"
                description="Format PDF, maksimal 10 MB.">
        <form method="POST" action="{{ route('mahasiswa.documents.store') }}" enctype="multipart/form-data"
              x-data="{ fileName: '', fileSize: '', dragging: false, title: @js(old('title', '')), submitting: false,
                        pick(file) {
                            if (!file) return;
                            this.fileName = file.name;
                            this.fileSize = (file.size / 1048576).toFixed(1) + ' MB';
                            if (!this.title) this.title = file.name.replace(/\.pdf$/i, '').replace(/[-_]+/g, ' ');
                        } }"
              x-on:submit="submitting = true">
            @csrf
            <input type="hidden" name="_form" value="upload">

            <div class="space-y-4 px-6 py-5">
                <label x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                       x-on:drop.prevent="dragging = false; $refs.file.files = $event.dataTransfer.files; pick($event.dataTransfer.files[0])"
                       :class="dragging ? 'border-primary-500 bg-primary-50' : 'border-slate-300 bg-slate-50 hover:border-primary-400 hover:bg-primary-50/50'"
                       class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-6 py-8 text-center transition @error('file') !border-red-300 @enderror">
                    <input x-ref="file" type="file" name="file" accept="application/pdf,.pdf" class="sr-only" x-on:change="pick($event.target.files[0])">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-white text-primary-600 shadow-sm ring-1 ring-slate-200">@svg('lucide-upload-cloud', 'h-6 w-6')</span>
                    <template x-if="!fileName">
                        <div class="mt-3">
                            <p class="text-sm font-semibold text-slate-700">Tarik & lepas file PDF di sini</p>
                            <p class="mt-1 text-xs text-slate-500">atau <span class="font-semibold text-primary-600">pilih dari perangkat</span></p>
                        </div>
                    </template>
                    <template x-if="fileName">
                        <div class="mt-3">
                            <p class="text-sm font-semibold text-slate-900" x-text="fileName"></p>
                            <p class="mt-1 text-xs text-slate-500" x-text="fileSize + ' · klik untuk mengganti'"></p>
                        </div>
                    </template>
                </label>
                @error('file')<p class="form-error -mt-2">{{ $message }}</p>@enderror

                <div>
                    <label for="upload-title" class="form-label">Judul dokumen <span class="text-danger">*</span></label>
                    <input id="upload-title" type="text" name="title" x-model="title" required class="form-control @error('title') form-control-error @enderror" placeholder="mis. Modul 3 — Normalisasi">
                    @error('title')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <x-ui.select label="Mata kuliah" name="course_id" placeholder="Tanpa mata kuliah"
                             :options="$courses->pluck('name', 'id')" :selected="request('course_id')" />

                <fieldset>
                    <legend class="form-label">Jenis dokumen <span class="text-danger">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($types as $type)
                            <label class="relative flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3.5 transition has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50/60 has-[:checked]:ring-1 has-[:checked]:ring-primary-500">
                                <input type="radio" name="type" value="{{ $type->value }}" class="mt-0.5 h-4 w-4 border-slate-300 text-primary-600 focus:ring-primary-500"
                                       @checked(old('type', 'materi') === $type->value)>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">{{ $type->label() }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">
                                        {{ $type === \App\Enums\DocumentType::Materi ? 'Slide, modul, atau catatan kuliah.' : 'Soal tugas untuk diekstrak otomatis.' }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('type')<p class="form-error">{{ $message }}</p>@enderror
                </fieldset>

                <x-ui.ai-box compact label="Diproses AI">
                    Setelah diunggah, dokumen akan diproses AI (dipecah & diindeks) agar bisa ditanyakan ke Asisten Belajar. Proses ini biasanya memakan waktu 1–3 menit.
                </x-ui.ai-box>
            </div>

            <div class="flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'document-upload')">Batal</x-ui.button>
                <x-ui.button type="submit" icon="upload-cloud" x-bind:disabled="submitting">
                    <span x-text="submitting ? 'Mengunggah…' : 'Upload'"></span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Modal hapus --}}
    <x-ui.modal name="document-delete" max-width="md" title="Hapus dokumen?" icon="trash-2" icon-tone="danger"
                description="Dokumen juga akan dihapus dari knowledge base AI.">
        <form method="POST" :action="action" x-data="{ action: '', title: '' }"
              x-on:open-modal.window="if ($event.detail?.name === 'document-delete') { action = $event.detail.action; title = $event.detail.title }">
            @csrf @method('DELETE')
            <p class="px-6 pt-4 text-sm text-slate-600">Dokumen <span class="font-semibold text-slate-900" x-text="title"></span> akan dihapus permanen.</p>
            <div class="mt-6 flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'document-delete')">Batal</x-ui.button>
                <x-ui.button type="submit" variant="danger" icon="trash-2">Hapus</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-app-layout>
