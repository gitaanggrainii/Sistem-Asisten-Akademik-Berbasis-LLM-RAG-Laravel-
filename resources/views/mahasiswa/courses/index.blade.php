<x-app-layout title="Mata Kuliah">
    @php
        $colorOptions = collect($colors)->map(fn ($c) => ['value' => $c->value, 'label' => $c->label(), 'class' => $c->solid()])->values();
        $dayOptions = collect($days)->map(fn ($d) => ['value' => $d->value, 'label' => $d->label()])->values();

        // Jika validasi gagal, buka kembali modal dengan isian lama.
        $reopen = $errors->any() && old('_form') === 'course'
            ? [
                'id' => old('_course_id') ?: null,
                'name' => old('name'), 'code' => old('code'), 'lecturer' => old('lecturer'),
                'sks' => old('sks', 3), 'color' => old('color', 'indigo'),
                'schedules' => old('schedules', []),
                'action' => old('_course_id') ? route('mahasiswa.courses.update', old('_course_id')) : route('mahasiswa.courses.store'),
            ]
            : null;
    @endphp

    <x-ui.page-header description="Kelola mata kuliah semester ini beserta jadwal kuliahnya.">
        <x-slot:actions>
            <x-ui.button icon="plus" x-data x-on:click="$dispatch('open-modal', { name: 'course-form', course: null })">Tambah MK</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($courses->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="book-open" title="Belum ada mata kuliah" description="Tambahkan mata kuliah agar dokumen, tugas, dan jadwal bisa dikelompokkan.">
                <x-ui.button icon="plus" x-data x-on:click="$dispatch('open-modal', { name: 'course-form', course: null })">Tambah MK Pertama</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($courses as $course)
                @php
                    $payload = [
                        'id' => $course->id,
                        'name' => $course->name,
                        'code' => $course->code,
                        'lecturer' => $course->lecturer,
                        'sks' => $course->sks,
                        'color' => $course->color,
                        'schedules' => $course->classSchedules->map(fn ($s) => [
                            'day' => $s->day->value,
                            'start_time' => substr($s->start_time, 0, 5),
                            'end_time' => substr($s->end_time, 0, 5),
                            'room' => $s->room,
                        ])->values(),
                        'action' => route('mahasiswa.courses.update', $course),
                    ];
                @endphp
                <article class="group relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                    <div class="h-1.5 {{ $course->palette->solid() }}"></div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    @if ($course->code)
                                        <span class="rounded-md px-1.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $course->palette->soft() }}">{{ $course->code }}</span>
                                    @endif
                                    <span class="text-xs font-medium text-slate-500">{{ $course->sks }} SKS</span>
                                </div>
                                <h3 class="mt-2 font-semibold leading-snug text-slate-900">{{ $course->name }}</h3>
                                <p class="mt-1 flex items-center gap-1.5 truncate text-sm text-slate-500">
                                    @svg('lucide-user', 'h-3.5 w-3.5 shrink-0') {{ $course->lecturer ?? 'Dosen belum diisi' }}
                                </p>
                            </div>

                            <x-ui.dropdown width="w-40">
                                <x-slot:trigger>
                                    <button type="button" class="-mr-2 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Menu {{ $course->name }}">
                                        @svg('lucide-more-vertical', 'h-5 w-5')
                                    </button>
                                </x-slot:trigger>
                                <x-slot:content>
                                    <x-ui.dropdown-item icon="pencil" x-on:click="$dispatch('open-modal', { name: 'course-form', course: {{ Js::from($payload) }} })">Edit</x-ui.dropdown-item>
                                    <x-ui.dropdown-item icon="trash-2" danger x-on:click="$dispatch('open-modal', { name: 'course-delete', name_: {{ Js::from($course->name) }}, action: {{ Js::from(route('mahasiswa.courses.destroy', $course)) }} })">Hapus</x-ui.dropdown-item>
                                </x-slot:content>
                            </x-ui.dropdown>
                        </div>

                        <div class="mb-5 mt-4 space-y-1.5">
                            @forelse ($course->classSchedules as $schedule)
                                <p class="flex items-center gap-2 text-sm text-slate-600">
                                    @svg('lucide-clock', 'h-3.5 w-3.5 shrink-0 text-slate-400')
                                    {{ $schedule->label }}
                                    @if ($schedule->room)<span class="text-slate-400">· {{ $schedule->room }}</span>@endif
                                </p>
                            @empty
                                <p class="text-sm italic text-slate-400">Jadwal belum diatur</p>
                            @endforelse
                        </div>

                        <div class="mt-auto grid grid-cols-2 gap-3 border-t border-slate-100 pt-4">
                            <a href="{{ route('mahasiswa.tasks.index', ['course_id' => $course->id]) }}" class="rounded-lg bg-slate-50 px-3 py-2 transition hover:bg-slate-100">
                                <p class="text-lg font-bold text-slate-900">{{ $course->active_tasks_count }}</p>
                                <p class="text-xs text-slate-500">Tugas aktif</p>
                            </a>
                            <a href="{{ route('mahasiswa.documents.index', ['course_id' => $course->id]) }}" class="rounded-lg bg-slate-50 px-3 py-2 transition hover:bg-slate-100">
                                <p class="text-lg font-bold text-slate-900">{{ $course->documents_count }}</p>
                                <p class="text-xs text-slate-500">Dokumen</p>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal tambah/edit --}}
    <x-ui.modal name="course-form" max-width="2xl" :show="(bool) $reopen">
        <form method="POST" :action="action"
              x-data="courseForm(@js($colorOptions), @js($dayOptions), @js($reopen), @js(route('mahasiswa.courses.store')))"
              x-on:open-modal.window="if ($event.detail?.name === 'course-form') fill($event.detail.course)">
            @csrf
            <input type="hidden" name="_form" value="course">
            <input type="hidden" name="_course_id" :value="id ?? ''">
            <template x-if="id"><input type="hidden" name="_method" value="PUT"></template>

            <div class="flex items-start justify-between gap-3 px-6 pt-6">
                <div>
                    <h3 class="text-base font-semibold text-slate-900" x-text="id ? 'Edit Mata Kuliah' : 'Tambah Mata Kuliah'"></h3>
                    <p class="mt-1 text-sm text-slate-500">Isi data MK dan jadwal kuliah mingguan.</p>
                </div>
                <button type="button" x-on:click="$dispatch('close-modal', 'course-form')" class="-mr-2 -mt-2 rounded-lg p-2 text-slate-400 hover:bg-slate-100" aria-label="Tutup">@svg('lucide-x', 'h-5 w-5')</button>
            </div>

            <div class="max-h-[65vh] space-y-4 overflow-y-auto px-6 py-5">
                <div class="grid gap-4 sm:grid-cols-6">
                    <div class="sm:col-span-4">
                        <label class="form-label">Nama mata kuliah <span class="text-danger">*</span></label>
                        <input type="text" name="name" x-model="name" required class="form-control @error('name') form-control-error @enderror" placeholder="mis. Basis Data Lanjut">
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label">Kode</label>
                        <input type="text" name="code" x-model="code" class="form-control" placeholder="IF3101">
                        @error('code')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-4">
                        <label class="form-label">Dosen</label>
                        <input type="text" name="lecturer" x-model="lecturer" class="form-control" placeholder="Nama dosen pengampu">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="form-label">SKS <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="6" name="sks" x-model="sks" required class="form-control @error('sks') form-control-error @enderror">
                        @error('sks')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">Warna label</label>
                    <input type="hidden" name="color" :value="color">
                    <div class="flex flex-wrap gap-2.5">
                        <template x-for="c in colors" :key="c.value">
                            <button type="button" x-on:click="color = c.value" :title="c.label"
                                    class="grid h-8 w-8 place-items-center rounded-full text-white ring-offset-2 transition"
                                    :class="[c.class, color === c.value ? 'ring-2 ring-slate-900' : 'hover:scale-110']">
                                <span x-show="color === c.value">@svg('lucide-check', 'h-4 w-4')</span>
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="form-label mb-0">Jadwal kuliah</label>
                        <button type="button" x-on:click="addSchedule()" class="inline-flex items-center gap-1 text-sm font-semibold text-primary-600 hover:text-primary-700">
                            @svg('lucide-plus', 'h-4 w-4') Tambah jadwal
                        </button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(s, i) in schedules" :key="s._key">
                            <div class="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-slate-50/60 p-2.5 sm:grid-cols-12">
                                <select :name="`schedules[${i}][day]`" x-model.number="s.day" class="form-control form-control-sm sm:col-span-3" aria-label="Hari">
                                    <template x-for="d in days" :key="d.value"><option :value="d.value" x-text="d.label" :selected="d.value == s.day"></option></template>
                                </select>
                                <input type="time" :name="`schedules[${i}][start_time]`" x-model="s.start_time" class="form-control form-control-sm sm:col-span-3" aria-label="Jam mulai">
                                <input type="time" :name="`schedules[${i}][end_time]`" x-model="s.end_time" class="form-control form-control-sm sm:col-span-3" aria-label="Jam selesai">
                                <div class="flex gap-2 sm:col-span-3">
                                    <input type="text" :name="`schedules[${i}][room]`" x-model="s.room" placeholder="Ruang" class="form-control form-control-sm" aria-label="Ruangan">
                                    <button type="button" x-on:click="schedules.splice(i, 1)" class="rounded-lg px-2 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus jadwal">@svg('lucide-trash-2', 'h-4 w-4')</button>
                                </div>
                            </div>
                        </template>
                        <p x-show="schedules.length === 0" class="rounded-lg border border-dashed border-slate-300 px-3 py-4 text-center text-sm text-slate-500">Belum ada jadwal.</p>
                    </div>
                    @error('schedules.*')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'course-form')">Batal</x-ui.button>
                <x-ui.button type="submit" icon="check">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Modal hapus --}}
    <x-ui.modal name="course-delete" max-width="md" title="Hapus mata kuliah?" icon="trash-2" icon-tone="danger"
                description="Dokumen dan tugas di MK ini tidak ikut terhapus, hanya dilepas dari MK.">
        <form method="POST" :action="action" x-data="{ action: '', label: '' }"
              x-on:open-modal.window="if ($event.detail?.name === 'course-delete') { action = $event.detail.action; label = $event.detail.name_ }">
            @csrf @method('DELETE')
            <p class="px-6 pt-4 text-sm text-slate-600">Mata kuliah <span class="font-semibold text-slate-900" x-text="label"></span> akan dihapus permanen.</p>
            <div class="mt-6 flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'course-delete')">Batal</x-ui.button>
                <x-ui.button type="submit" variant="danger" icon="trash-2">Hapus</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @push('scripts')
        <script>
            function courseForm(colors, days, reopen, storeUrl) {
                let key = 0;
                const withKey = (row) => ({ ...row, _key: ++key });
                const blank = { id: null, name: '', code: '', lecturer: '', sks: 3, color: 'indigo', schedules: [], action: storeUrl };

                return {
                    colors, days, ...blank,
                    init() {
                        if (reopen) this.fill(reopen);
                    },
                    fill(course) {
                        const data = { ...blank, ...(course || {}) };
                        this.id = data.id;
                        this.name = data.name ?? '';
                        this.code = data.code ?? '';
                        this.lecturer = data.lecturer ?? '';
                        this.sks = data.sks ?? 3;
                        this.color = data.color ?? 'indigo';
                        this.action = data.action ?? storeUrl;
                        this.schedules = (data.schedules || []).map(withKey);
                        if (!course) this.addSchedule();
                    },
                    addSchedule() {
                        this.schedules.push(withKey({ day: 1, start_time: '08:00', end_time: '09:40', room: '' }));
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
