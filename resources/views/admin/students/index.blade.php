<x-admin-layout title="Mahasiswa">
    <x-ui.page-header description="Daftar mahasiswa terdaftar. Isi chat mahasiswa tidak ditampilkan demi privasi." />

    {{-- Filter --}}
    <form method="GET" class="mb-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">@svg('lucide-search', 'h-4 w-4')</span>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, username, NIM, atau email…" class="form-control pl-9">
        </div>
        <select name="status" onchange="this.form.submit()" class="form-control sm:w-48" aria-label="Filter status">
            <option value="">Semua status ({{ $totals['all'] }})</option>
            <option value="active" @selected($status === 'active')>Aktif ({{ $totals['active'] }})</option>
            <option value="inactive" @selected($status === 'inactive')>Nonaktif ({{ $totals['inactive'] }})</option>
        </select>
        <div class="flex gap-2">
            <x-ui.button type="submit" variant="secondary" icon="search">Cari</x-ui.button>
            @if ($search !== '' || $status)
                <x-ui.button :href="route('admin.students.index')" variant="ghost">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($students->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="user-search" title="Mahasiswa tidak ditemukan" description="Coba kata kunci lain atau hapus filter.">
                <x-ui.button :href="route('admin.students.index')" variant="secondary">Reset filter</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th class="th">Nama</th>
                    <th class="th">NIM</th>
                    <th class="th">Prodi</th>
                    <th class="th text-center">Smt</th>
                    <th class="th text-center">Dokumen</th>
                    <th class="th text-center">Tugas</th>
                    <th class="th">Status</th>
                    <th class="th">Terdaftar</th>
                    <th class="th text-right">Aksi</th>
                </tr>
            </x-slot:head>

            @foreach ($students as $student)
                <tr class="hover:bg-slate-50/60">
                    <td class="td">
                        <div class="flex min-w-[12rem] items-center gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-semibold text-primary-700">{{ $student->initials }}</span>
                            <div class="min-w-0">
                                <a href="{{ route('admin.students.show', $student) }}" class="block truncate font-medium text-slate-900 hover:text-primary-600">{{ $student->name }}</a>
                                <p class="truncate text-xs text-slate-500">{{ '@'.$student->username }} · {{ $student->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="td font-mono text-xs text-slate-600">{{ $student->nim ?? '—' }}</td>
                    <td class="td whitespace-nowrap text-slate-600">{{ $student->prodi ?? '—' }}</td>
                    <td class="td text-center text-slate-600">{{ $student->semester ?? '—' }}</td>
                    <td class="td text-center tabular-nums">{{ $student->documents_count }}</td>
                    <td class="td text-center tabular-nums">{{ $student->tasks_count }}</td>
                    <td class="td">
                        <x-ui.badge :variant="$student->is_active ? 'success' : 'neutral'" dot>{{ $student->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                    </td>
                    <td class="td whitespace-nowrap text-slate-600">{{ $student->created_at->translatedFormat('d M Y') }}</td>
                    <td class="td">
                        <div class="flex justify-end gap-1.5">
                            <x-ui.button :href="route('admin.students.show', $student)" variant="ghost" size="xs" icon="eye">Detail</x-ui.button>
                            <form method="POST" action="{{ route('admin.students.toggle-active', $student) }}"
                                  x-data x-on:submit="if (! confirm({{ Js::from($student->is_active ? 'Nonaktifkan akun '.$student->name.'? Mahasiswa tidak akan bisa login.' : 'Aktifkan kembali akun '.$student->name.'?') }})) $event.preventDefault()">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit" size="xs" :variant="$student->is_active ? 'danger-soft' : 'secondary'" :icon="$student->is_active ? 'user-x' : 'user-check'">
                                    {{ $student->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($students->hasPages())
                <x-slot:footer>{{ $students->links() }}</x-slot:footer>
            @endif
        </x-ui.table>
    @endif
</x-admin-layout>
