<x-guest-layout title="Lengkapi Profil Akademik">
    @php
        $colorOptions = collect($colors)->map(fn ($c) => ['value' => $c->value, 'label' => $c->label(), 'class' => $c->solid()])->values();
        $dayOptions = collect($days)->map(fn ($d) => ['value' => $d->value, 'label' => $d->label()])->values();
        $initial = [
            'step' => $errors->hasAny(['courses.*', 'courses']) ? 2 : ($errors->hasAny(['slots.*', 'slots']) ? 3 : 1),
            'prodi' => old('prodi', $user->prodi ?? ''),
            'semester' => old('semester', $user->semester ?? ''),
            'courses' => old('courses', []),
            'slots' => old('slots', [
                ['day' => 1, 'start_time' => '19:00', 'end_time' => '21:00'],
                ['day' => 3, 'start_time' => '19:00', 'end_time' => '21:00'],
            ]),
        ];
        $steps = [
            1 => ['Profil', 'Prodi & semester'],
            2 => ['Mata Kuliah', 'MK & jadwal kuliah'],
            3 => ['Waktu Belajar', 'Slot belajar mingguan'],
        ];
    @endphp

    <div class="min-h-screen bg-slate-50">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4 sm:px-6">
                @include('partials.logo')
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm font-medium text-slate-500 hover:text-slate-700">Keluar</button>
                </form>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-12"
              x-data="onboardingWizard(@js($initial), @js($colorOptions), @js($dayOptions))">

            <div class="text-center">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Halo, {{ strtok($user->name, ' ') }}! 👋</h1>
                <p class="mt-2 text-sm text-slate-500">Lengkapi data akademikmu supaya asisten bisa membantu lebih tepat. Hanya butuh 2 menit.</p>
            </div>

            {{-- Indikator langkah --}}
            <ol class="mx-auto mt-8 flex max-w-2xl items-center">
                @foreach ($steps as $n => [$label, $sub])
                    <li class="flex flex-1 items-center {{ $loop->last ? 'flex-none' : '' }}">
                        <div class="flex items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-sm font-bold ring-4 transition"
                                  :class="step > {{ $n }} ? 'bg-primary-600 text-white ring-primary-100' : (step === {{ $n }} ? 'bg-primary-600 text-white ring-primary-100' : 'bg-white text-slate-400 ring-slate-100 border border-slate-200')">
                                <span x-show="step <= {{ $n }}">{{ $n }}</span>
                                <span x-show="step > {{ $n }}" x-cloak>@svg('lucide-check', 'h-4 w-4')</span>
                            </span>
                            <span class="hidden sm:block">
                                <span class="block text-sm font-semibold" :class="step >= {{ $n }} ? 'text-slate-900' : 'text-slate-400'">{{ $label }}</span>
                                <span class="block text-xs text-slate-500">{{ $sub }}</span>
                            </span>
                        </div>
                        @unless ($loop->last)
                            <span class="mx-3 h-0.5 flex-1 rounded-full transition" :class="step > {{ $n }} ? 'bg-primary-600' : 'bg-slate-200'"></span>
                        @endunless
                    </li>
                @endforeach
            </ol>

            @if ($errors->any())
                <x-ui.alert variant="danger" title="Periksa kembali isianmu" class="mx-auto mt-6 max-w-2xl">
                    {{ $errors->first() }}
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('mahasiswa.onboarding.store') }}" class="mt-8" x-on:submit="submitting = true">
                @csrf

                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    {{-- Langkah 1 --}}
                    <section x-show="step === 1" class="p-6 sm:p-8">
                        <h2 class="text-lg font-semibold text-slate-900">Profil akademik</h2>
                        <p class="mt-1 text-sm text-slate-500">Informasi ini membantu asisten menyesuaikan tingkat penjelasan.</p>

                        <div class="mt-6 grid gap-5 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label for="prodi" class="form-label">Program studi <span class="text-danger">*</span></label>
                                <input id="prodi" name="prodi" type="text" x-model="prodi" list="prodi-list" placeholder="mis. Informatika" class="form-control @error('prodi') form-control-error @enderror">
                                <datalist id="prodi-list">
                                    <option value="Informatika"><option value="Sistem Informasi"><option value="Teknik Komputer"><option value="Data Science"><option value="Teknik Elektro">
                                </datalist>
                                @error('prodi')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                                <select id="semester" name="semester" x-model="semester" class="form-control @error('semester') form-control-error @enderror">
                                    <option value="">Pilih</option>
                                    @for ($i = 1; $i <= 14; $i++)
                                        <option value="{{ $i }}">Semester {{ $i }}</option>
                                    @endfor
                                </select>
                                @error('semester')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <p x-show="stepError" x-text="stepError" x-cloak class="form-error"></p>
                    </section>

                    {{-- Langkah 2 --}}
                    <section x-show="step === 2" x-cloak class="p-6 sm:p-8">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-slate-900">Mata kuliah semester ini</h2>
                                <p class="mt-1 text-sm text-slate-500">Tambahkan MK beserta jadwal kuliahnya. Bisa dilengkapi nanti.</p>
                            </div>
                            <x-ui.button variant="secondary" size="sm" icon="plus" x-on:click="addCourse()">Tambah MK</x-ui.button>
                        </div>

                        <div class="mt-6 space-y-4">
                            <template x-for="(course, i) in courses" :key="course._key">
                                <div class="relative rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                    <div class="mb-3 flex items-center justify-between">
                                        <span class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                            <span class="h-2.5 w-2.5 rounded-full" :class="colorClass(course.color)"></span>
                                            <span x-text="'Mata kuliah ' + (i + 1)"></span>
                                        </span>
                                        <button type="button" x-on:click="removeCourse(i)" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus baris">
                                            @svg('lucide-trash-2', 'h-4 w-4')
                                        </button>
                                    </div>
                                    <div class="grid gap-3 sm:grid-cols-12">
                                        <div class="sm:col-span-5">
                                            <label class="form-label text-xs">Nama MK</label>
                                            <input type="text" :name="`courses[${i}][name]`" x-model="course.name" placeholder="mis. Basis Data" class="form-control form-control-sm">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="form-label text-xs">Kode</label>
                                            <input type="text" :name="`courses[${i}][code]`" x-model="course.code" placeholder="IF3101" class="form-control form-control-sm">
                                        </div>
                                        <div class="sm:col-span-1">
                                            <label class="form-label text-xs">SKS</label>
                                            <input type="number" min="1" max="6" :name="`courses[${i}][sks]`" x-model="course.sks" class="form-control form-control-sm">
                                        </div>
                                        <div class="sm:col-span-4">
                                            <label class="form-label text-xs">Dosen</label>
                                            <input type="text" :name="`courses[${i}][lecturer]`" x-model="course.lecturer" placeholder="Nama dosen" class="form-control form-control-sm">
                                        </div>
                                        <div class="sm:col-span-5">
                                            <label class="form-label text-xs">Warna label</label>
                                            <input type="hidden" :name="`courses[${i}][color]`" :value="course.color">
                                            <div class="flex flex-wrap gap-2 pt-1">
                                                <template x-for="c in colors" :key="c.value">
                                                    <button type="button" x-on:click="course.color = c.value" :title="c.label"
                                                            class="h-7 w-7 rounded-full ring-offset-2 transition"
                                                            :class="[c.class, course.color === c.value ? 'ring-2 ring-slate-900' : 'hover:scale-110']"></button>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="form-label text-xs">Hari</label>
                                            <select :name="`courses[${i}][day]`" x-model.number="course.day" class="form-control form-control-sm">
                                                <template x-for="d in days" :key="d.value">
                                                    <option :value="d.value" x-text="d.label" :selected="d.value == course.day"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="form-label text-xs">Mulai</label>
                                            <input type="time" :name="`courses[${i}][start_time]`" x-model="course.start_time" class="form-control form-control-sm">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="form-label text-xs">Selesai</label>
                                            <input type="time" :name="`courses[${i}][end_time]`" x-model="course.end_time" class="form-control form-control-sm">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div x-show="courses.length === 0" class="rounded-xl border border-dashed border-slate-300">
                                <x-ui.empty-state compact icon="book-open" title="Belum ada mata kuliah" description="Tambahkan MK yang kamu ambil semester ini.">
                                    <x-ui.button size="sm" icon="plus" x-on:click="addCourse()">Tambah MK</x-ui.button>
                                </x-ui.empty-state>
                            </div>
                        </div>
                    </section>

                    {{-- Langkah 3 --}}
                    <section x-show="step === 3" x-cloak class="p-6 sm:p-8">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-slate-900">Kapan kamu biasa belajar?</h2>
                                <p class="mt-1 text-sm text-slate-500">Slot ini dipakai untuk menyusun rencana belajar otomatis.</p>
                            </div>
                            <x-ui.button variant="secondary" size="sm" icon="plus" x-on:click="addSlot()">Tambah Slot</x-ui.button>
                        </div>

                        <div class="mt-6 space-y-3">
                            <template x-for="(slot, i) in slots" :key="slot._key">
                                <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                    <div class="min-w-[9rem] flex-1">
                                        <label class="form-label text-xs">Hari</label>
                                        <select :name="`slots[${i}][day]`" x-model.number="slot.day" class="form-control form-control-sm">
                                            <template x-for="d in days" :key="d.value">
                                                <option :value="d.value" x-text="d.label" :selected="d.value == slot.day"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div class="w-32">
                                        <label class="form-label text-xs">Mulai</label>
                                        <input type="time" :name="`slots[${i}][start_time]`" x-model="slot.start_time" class="form-control form-control-sm">
                                    </div>
                                    <div class="w-32">
                                        <label class="form-label text-xs">Selesai</label>
                                        <input type="time" :name="`slots[${i}][end_time]`" x-model="slot.end_time" class="form-control form-control-sm">
                                    </div>
                                    <button type="button" x-on:click="slots.splice(i, 1)" class="mb-1 rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus slot">
                                        @svg('lucide-trash-2', 'h-4 w-4')
                                    </button>
                                </div>
                            </template>

                            <div x-show="slots.length === 0" class="rounded-xl border border-dashed border-slate-300">
                                <x-ui.empty-state compact icon="clock" title="Belum ada slot belajar" description="Tambahkan minimal satu waktu belajar rutin.">
                                    <x-ui.button size="sm" icon="plus" x-on:click="addSlot()">Tambah Slot</x-ui.button>
                                </x-ui.empty-state>
                            </div>
                        </div>
                    </section>

                    {{-- Navigasi --}}
                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <button type="submit" form="skip-form" class="text-sm font-medium text-slate-500 hover:text-slate-700">Lewati untuk sekarang</button>
                        <div class="flex gap-2">
                            <x-ui.button variant="secondary" x-show="step > 1" x-cloak x-on:click="step--" icon="arrow-left">Kembali</x-ui.button>
                            <x-ui.button x-show="step < 3" x-on:click="next()" icon-right="arrow-right">Lanjut</x-ui.button>
                            <x-ui.button type="submit" x-show="step === 3" x-cloak icon="check" x-bind:disabled="submitting">
                                <span x-text="submitting ? 'Menyimpan…' : 'Selesai'"></span>
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </form>

            <form id="skip-form" method="POST" action="{{ route('mahasiswa.onboarding.skip') }}">@csrf</form>
        </main>
    </div>

    @push('scripts')
        <script>
            function onboardingWizard(initial, colors, days) {
                let key = 0;
                const withKey = (row) => ({ ...row, _key: ++key });

                return {
                    step: initial.step,
                    prodi: initial.prodi ?? '',
                    semester: String(initial.semester ?? ''),
                    courses: (initial.courses || []).map(withKey),
                    slots: (initial.slots || []).map(withKey),
                    colors,
                    days,
                    stepError: '',
                    submitting: false,
                    colorClass(value) {
                        return (this.colors.find((c) => c.value === value) || this.colors[0]).class;
                    },
                    addCourse() {
                        const color = this.colors[this.courses.length % this.colors.length].value;
                        this.courses.push(withKey({ name: '', code: '', sks: 3, lecturer: '', color, day: 1, start_time: '08:00', end_time: '09:40' }));
                    },
                    removeCourse(i) {
                        this.courses.splice(i, 1);
                    },
                    addSlot() {
                        this.slots.push(withKey({ day: 1, start_time: '19:00', end_time: '21:00' }));
                    },
                    next() {
                        this.stepError = '';
                        if (this.step === 1 && (!this.prodi.trim() || !this.semester)) {
                            this.stepError = 'Program studi dan semester wajib diisi.';
                            return;
                        }
                        if (this.step === 1 && this.courses.length === 0) this.addCourse();
                        this.step++;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    },
                };
            }
        </script>
    @endpush
</x-guest-layout>
