<x-app-layout title="Pengaturan">
    @php
        $tabs = [
            'profil' => ['Profil', 'user', 'Data diri & akademik'],
            'akun' => ['Akun', 'key-round', 'Email & password'],
            'waktu' => ['Waktu Belajar', 'clock', 'Slot belajar mingguan'],
            'notifikasi' => ['Notifikasi', 'bell', 'Pengingat deadline'],
        ];
        $dayOptions = collect($days)->map(fn ($d) => ['value' => $d->value, 'label' => $d->label()])->values();
        $initialSlots = old('slots', $slots->map(fn ($s) => [
            'day' => $s->day->value,
            'start_time' => substr($s->start_time, 0, 5),
            'end_time' => substr($s->end_time, 0, 5),
        ])->all());
    @endphp

    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]" x-data="{ tab: @js($tab) }">
        {{-- Navigasi tab --}}
        <nav class="scrollbar-thin flex gap-1 overflow-x-auto lg:flex-col" aria-label="Pengaturan">
            @foreach ($tabs as $key => [$label, $icon, $sub])
                <a href="{{ route('mahasiswa.settings.index', ['tab' => $key]) }}"
                   x-on:click.prevent="tab = @js($key); history.replaceState(null, '', @js(route('mahasiswa.settings.index', ['tab' => $key])))"
                   :class="tab === @js($key) ? 'bg-white text-primary-700 shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:bg-white/70 hover:text-slate-900'"
                   class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-2.5 transition">
                    @svg('lucide-'.$icon, 'h-5 w-5 shrink-0 opacity-80')
                    <span>
                        <span class="block text-sm font-semibold">{{ $label }}</span>
                        <span class="hidden text-xs text-slate-500 lg:block">{{ $sub }}</span>
                    </span>
                </a>
            @endforeach
        </nav>

        <div class="min-w-0">
            {{-- Profil --}}
            <section x-show="tab === 'profil'" @if ($tab !== 'profil') x-cloak @endif>
                <x-ui.card title="Profil" description="Informasi ini tampil di akunmu dan membantu asisten menyesuaikan jawaban." icon="user">
                    <form method="POST" action="{{ route('mahasiswa.settings.profile') }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="flex items-center gap-4 pb-2">
                            <span class="grid h-16 w-16 place-items-center rounded-full bg-primary-600 text-xl font-bold text-white">{{ $user->initials }}</span>
                            <div>
                                <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                <p class="text-sm text-slate-500">Bergabung {{ $user->created_at->translatedFormat('F Y') }}</p>
                            </div>
                        </div>
                        <x-ui.input label="Nama lengkap" name="name" :value="$user->name" required />
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input label="Username" name="username" icon="at-sign" :value="$user->username" required />
                            <x-ui.input label="NIM" name="nim" icon="hash" :value="$user->nim" inputmode="numeric" />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <x-ui.input label="Program studi" name="prodi" :value="$user->prodi" class="sm:col-span-2" />
                            <x-ui.select label="Semester" name="semester" placeholder="Pilih" :selected="$user->semester"
                                         :options="collect(range(1, 14))->mapWithKeys(fn ($i) => [$i => 'Semester '.$i])" />
                        </div>
                        <div class="flex justify-end border-t border-slate-100 pt-4">
                            <x-ui.button type="submit" icon="check">Simpan Profil</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            </section>

            {{-- Akun --}}
            <section x-show="tab === 'akun'" @if ($tab !== 'akun') x-cloak @endif class="space-y-6">
                <x-ui.card title="Email" description="Dipakai untuk notifikasi dan pemulihan akun." icon="mail">
                    <form method="POST" action="{{ route('mahasiswa.settings.account') }}" class="space-y-4">
                        @csrf @method('PUT')
                        <x-ui.input label="Alamat email" name="email" type="email" icon="mail" :value="$user->email" required />
                        <div class="flex justify-end">
                            <x-ui.button type="submit" icon="check">Simpan Email</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>

                <x-ui.card title="Ubah password" description="Gunakan minimal 8 karakter yang sulit ditebak." icon="key-round">
                    <form method="POST" action="{{ route('mahasiswa.settings.password') }}" class="space-y-4">
                        @csrf @method('PUT')
                        <x-ui.input label="Password saat ini" name="current_password" type="password" autocomplete="current-password" required />
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input label="Password baru" name="password" type="password" autocomplete="new-password" required />
                            <x-ui.input label="Konfirmasi password baru" name="password_confirmation" type="password" autocomplete="new-password" required />
                        </div>
                        <div class="flex justify-end">
                            <x-ui.button type="submit" icon="lock">Ubah Password</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            </section>

            {{-- Waktu belajar --}}
            <section x-show="tab === 'waktu'" @if ($tab !== 'waktu') x-cloak @endif>
                <x-ui.card title="Waktu belajar" description="Slot ini dipakai saat menyusun rencana belajar otomatis." icon="clock">
                    <form method="POST" action="{{ route('mahasiswa.settings.study-slots') }}"
                          x-data="{ slots: @js(array_values($initialSlots)).map((s, i) => ({ ...s, _key: i })), days: @js($dayOptions), next: 1000,
                                    add() { this.slots.push({ day: 1, start_time: '19:00', end_time: '21:00', _key: this.next++ }) } }">
                        @csrf @method('PUT')
                        <div class="space-y-2">
                            <template x-for="(slot, i) in slots" :key="slot._key">
                                <div class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/60 p-2.5">
                                    <select :name="`slots[${i}][day]`" x-model.number="slot.day" class="form-control form-control-sm w-40" aria-label="Hari">
                                        <template x-for="d in days" :key="d.value"><option :value="d.value" x-text="d.label" :selected="d.value == slot.day"></option></template>
                                    </select>
                                    <input type="time" :name="`slots[${i}][start_time]`" x-model="slot.start_time" class="form-control form-control-sm w-32" aria-label="Jam mulai">
                                    <span class="text-slate-400">–</span>
                                    <input type="time" :name="`slots[${i}][end_time]`" x-model="slot.end_time" class="form-control form-control-sm w-32" aria-label="Jam selesai">
                                    <button type="button" x-on:click="slots.splice(i, 1)" class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-danger" aria-label="Hapus slot">@svg('lucide-trash-2', 'h-4 w-4')</button>
                                </div>
                            </template>
                            <div x-show="slots.length === 0" class="rounded-lg border border-dashed border-slate-300">
                                <x-ui.empty-state compact icon="clock" title="Belum ada slot belajar" description="Tambahkan waktu belajar rutinmu." />
                            </div>
                            @error('slots.*')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">
                            <x-ui.button variant="secondary" icon="plus" x-on:click="add()">Tambah Slot</x-ui.button>
                            <x-ui.button type="submit" icon="check">Simpan</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            </section>

            {{-- Notifikasi --}}
            <section x-show="tab === 'notifikasi'" @if ($tab !== 'notifikasi') x-cloak @endif>
                <x-ui.card title="Notifikasi" description="Atur pengingat deadline tugas." icon="bell">
                    <form method="POST" action="{{ route('mahasiswa.settings.notifications') }}">
                        @csrf @method('PUT')
                        <div class="divide-y divide-slate-100">
                            @foreach ([
                                'notify_h3' => ['Pengingat H-3', 'Kirim notifikasi 3 hari sebelum deadline tugas.'],
                                'notify_h1' => ['Pengingat H-1', 'Kirim notifikasi 1 hari sebelum deadline tugas.'],
                            ] as $field => [$label, $help])
                                <label class="flex cursor-pointer items-center justify-between gap-4 py-4 first:pt-0" x-data="{ on: @js((bool) old($field, $user->{$field})) }">
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-900">{{ $label }}</span>
                                        <span class="mt-0.5 block text-sm text-slate-500">{{ $help }}</span>
                                    </span>
                                    <input type="hidden" name="{{ $field }}" :value="on ? 1 : 0">
                                    <button type="button" role="switch" :aria-checked="on.toString()" x-on:click="on = ! on"
                                            :class="on ? 'bg-primary-600' : 'bg-slate-200'"
                                            class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2">
                                        <span :class="on ? 'translate-x-5' : 'translate-x-0.5'" class="mt-0.5 inline-block h-5 w-5 rounded-full bg-white shadow transition"></span>
                                    </button>
                                </label>
                            @endforeach
                        </div>
                        <div class="flex justify-end border-t border-slate-100 pt-4">
                            <x-ui.button type="submit" icon="check">Simpan</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            </section>
        </div>
    </div>
</x-app-layout>
