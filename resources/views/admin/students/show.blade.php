<x-admin-layout :title="$student->name">
    <div class="mb-5">
        <a href="{{ route('admin.students.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            @svg('lucide-arrow-left', 'h-4 w-4') Kembali ke daftar mahasiswa
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Profil --}}
        <x-ui.card>
            <div class="flex flex-col items-center text-center">
                <span class="grid h-20 w-20 place-items-center rounded-full bg-primary-600 text-2xl font-bold text-white">{{ $student->initials }}</span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">{{ $student->name }}</h2>
                <p class="text-sm text-slate-500">{{ '@'.$student->username }}</p>
                <x-ui.badge :variant="$student->is_active ? 'success' : 'neutral'" dot class="mt-3">{{ $student->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
            </div>

            <dl class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-sm">
                @foreach ([
                    'NIM' => $student->nim ?? '—',
                    'Email' => $student->email,
                    'Program studi' => $student->prodi ?? '—',
                    'Semester' => $student->semester ?? '—',
                    'Terdaftar' => $student->created_at->translatedFormat('d F Y'),
                    'Onboarding' => $student->onboarded_at ? 'Selesai '.$student->onboarded_at->translatedFormat('d M Y') : 'Belum',
                ] as $label => $value)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="truncate text-right font-medium text-slate-900" title="{{ $value }}">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <form method="POST" action="{{ route('admin.students.toggle-active', $student) }}" class="mt-6"
                  x-data x-on:submit="if (! confirm({{ Js::from($student->is_active ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?') }})) $event.preventDefault()">
                @csrf @method('PATCH')
                <x-ui.button type="submit" class="w-full" :variant="$student->is_active ? 'danger-soft' : 'primary'" :icon="$student->is_active ? 'user-x' : 'user-check'">
                    {{ $student->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </x-ui.button>
            </form>
        </x-ui.card>

        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan aktivitas --}}
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <x-ui.stat-card label="Mata kuliah" :value="$student->courses_count" icon="book-open" />
                <x-ui.stat-card label="Dokumen" :value="$student->documents_count" icon="file-text" tone="accent" />
                <x-ui.stat-card label="Tugas" :value="$student->tasks_count" icon="list-checks" tone="info" />
                <x-ui.stat-card label="Sesi chat" :value="$student->chat_sessions_count" icon="messages-square" tone="ai" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <x-ui.card title="Dokumen per status" icon="file-text" icon-tone="accent">
                    <ul class="space-y-3">
                        @foreach (\App\Enums\DocumentStatus::cases() as $s)
                            @php $count = $documentsByStatus[$s->value]; $pct = $student->documents_count ? $count / $student->documents_count * 100 : 0; @endphp
                            <li>
                                <div class="mb-1 flex justify-between text-sm"><x-ui.badge :variant="$s->badge()" dot>{{ $s->label() }}</x-ui.badge><span class="font-semibold tabular-nums text-slate-700">{{ $count }}</span></div>
                                <x-ui.progress :value="$pct" color="bg-slate-400" size="xs" />
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
                <x-ui.card title="Tugas per status" icon="list-checks">
                    <ul class="space-y-3">
                        @foreach (\App\Enums\TaskStatus::cases() as $s)
                            @php $count = $tasksByStatus[$s->value]; $pct = $student->tasks_count ? $count / $student->tasks_count * 100 : 0; @endphp
                            <li>
                                <div class="mb-1 flex justify-between text-sm"><x-ui.badge :variant="$s->badge()" dot>{{ $s->label() }}</x-ui.badge><span class="font-semibold tabular-nums text-slate-700">{{ $count }}</span></div>
                                <x-ui.progress :value="$pct" color="bg-slate-400" size="xs" />
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            </div>

            <x-ui.alert variant="info" icon="shield-check" title="Privasi percakapan">
                Isi chat mahasiswa tidak ditampilkan. Aktivitas chat terakhir: {{ $lastChatAt ? \Illuminate\Support\Carbon::parse($lastChatAt)->diffForHumans() : 'belum pernah' }}.
            </x-ui.alert>

            <x-ui.card title="Dokumen terbaru" icon="clock" icon-tone="neutral" :padding="false">
                @if ($recentDocuments->isEmpty())
                    <x-ui.empty-state compact icon="file-x" title="Belum ada dokumen" />
                @else
                    <x-ui.table flush>
                        <x-slot:head>
                            <tr><th class="th">Judul</th><th class="th">MK</th><th class="th">Jenis</th><th class="th">Status</th><th class="th">Diunggah</th></tr>
                        </x-slot:head>
                        @foreach ($recentDocuments as $document)
                            <tr>
                                <td class="td"><span class="block max-w-xs truncate font-medium text-slate-900">{{ $document->title }}</span><span class="text-xs text-slate-500">{{ $document->formatted_size }}</span></td>
                                <td class="td"><x-ui.course-label :course="$document->course" /></td>
                                <td class="td"><x-ui.badge :variant="$document->type->badge()">{{ $document->type->label() }}</x-ui.badge></td>
                                <td class="td"><x-ui.badge :variant="$document->status->badge()" dot>{{ $document->status->label() }}</x-ui.badge></td>
                                <td class="td whitespace-nowrap text-slate-600">{{ $document->created_at->translatedFormat('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-admin-layout>
