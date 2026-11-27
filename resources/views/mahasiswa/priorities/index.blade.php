<x-app-layout title="Rekomendasi Prioritas">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-2xl">
            <p class="text-sm text-slate-500">Urutan pengerjaan tugas aktif berdasarkan skor 0–100 dan penjelasan dari AI.</p>
            <p class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
                @svg('lucide-history', 'h-3.5 w-3.5')
                @if ($lastUpdated)
                    Terakhir diperbarui {{ $lastUpdated->diffForHumans() }} ({{ $lastUpdated->translatedFormat('d M Y, H.i') }})
                @else
                    Belum pernah diperbarui
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('mahasiswa.priorities.refresh') }}" x-data="{ loading: false }" x-on:submit="loading = true">
            @csrf
            <x-ui.button type="submit" variant="ai" icon="refresh-cw" x-bind:disabled="loading" x-bind:class="loading && '[&>svg]:animate-spin'">
                <span x-text="loading ? 'Menghitung…' : 'Perbarui Rekomendasi'"></span>
            </x-ui.button>
        </form>
    </div>

    @if (session('priority_summary'))
        <x-ui.ai-box title="Ringkasan" class="mb-6">{{ session('priority_summary') }}</x-ui.ai-box>
    @endif

    {{-- Faktor skor --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['Kedekatan deadline', $weights['deadline'], 'calendar-clock', 'bg-red-50 text-danger', 'bg-danger', "100 jika hari ini, turun linear sampai 0 pada {$horizonDays} hari."],
            ['Bobot nilai', $weights['grade'], 'percent', 'bg-amber-50 text-warning', 'bg-warning', 'Persentase kontribusi tugas terhadap nilai akhir.'],
            ['Sisa beban kerja', $weights['load'], 'hourglass', 'bg-blue-50 text-info', 'bg-info', 'Total estimasi jam subtugas yang belum selesai.'],
        ] as [$label, $weight, $icon, $tone, $bar, $help])
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-lg {{ $tone }}">@svg('lucide-'.$icon, 'h-[18px] w-[18px]')</span>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-slate-900">{{ $label }}</p>
                        <p class="text-xs text-slate-500">Bobot {{ (int) $weight }}%</p>
                    </div>
                    <span class="text-2xl font-bold text-slate-900">{{ (int) $weight }}<span class="text-sm text-slate-400">%</span></span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-1.5 rounded-full {{ $bar }}" style="width: {{ $weight }}%"></div></div>
                <p class="mt-2 text-xs text-slate-500">{{ $help }}</p>
            </div>
        @endforeach
    </div>

    @if ($tasks->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="party-popper" title="Tidak ada tugas aktif" description="Semua tugas sudah selesai. Tambahkan tugas baru untuk mendapatkan rekomendasi prioritas.">
                <x-ui.button :href="route('mahasiswa.tasks.create')" icon="plus">Tambah Tugas</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <ol class="space-y-4">
            @foreach ($tasks as $task)
                @php $b = $breakdowns[$task->id]; @endphp
                <li class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 p-5 md:flex-row">
                        <div class="flex items-start gap-4 md:w-2/5">
                            <span @class([
                                'grid h-10 w-10 shrink-0 place-items-center rounded-xl text-base font-bold',
                                'bg-primary-600 text-white' => $loop->first && $task->priority_score !== null,
                                'bg-slate-100 text-slate-600' => ! ($loop->first && $task->priority_score !== null),
                            ])>{{ $loop->iteration }}</span>
                            <div class="min-w-0">
                                <a href="{{ route('mahasiswa.tasks.show', $task) }}" class="font-semibold text-slate-900 hover:text-primary-600">{{ $task->title }}</a>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                    <x-ui.course-label :course="$task->course" />
                                    <x-ui.priority-badge :task="$task" />
                                </div>
                                <dl class="mt-3 grid grid-cols-3 gap-2 text-xs">
                                    <div>
                                        <dt class="text-slate-400">Deadline</dt>
                                        <dd @class(['mt-0.5 font-semibold', 'text-danger' => $task->is_urgent, 'text-slate-700' => ! $task->is_urgent])>{{ $task->days_left_label }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-slate-400">Bobot</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-700">{{ $task->weight !== null ? $task->weight.'%' : '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-slate-400">Sisa estimasi</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-700">{{ rtrim(rtrim(number_format($b['remaining_hours'], 1, ',', ''), '0'), ',') ?: '0' }} jam</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        <div class="flex-1 space-y-3">
                            @if ($task->priority_reason)
                                <x-ui.ai-box compact>{{ $task->priority_reason }}</x-ui.ai-box>
                            @else
                                <div class="rounded-xl border border-dashed border-slate-300 px-3 py-2.5 text-sm text-slate-500">
                                    Belum ada penjelasan. Klik <b>Perbarui Rekomendasi</b> untuk meminta alasan dari AI.
                                </div>
                            @endif

                            <div class="grid grid-cols-3 gap-3 text-[11px] text-slate-500">
                                @foreach ([['Deadline', $b['deadline'], 'bg-danger'], ['Bobot', $b['weight'], 'bg-warning'], ['Beban', $b['load'], 'bg-info']] as [$name, $val, $color])
                                    <div>
                                        <div class="mb-1 flex justify-between"><span>{{ $name }}</span><span class="font-semibold tabular-nums text-slate-700">{{ (int) $val }}</span></div>
                                        <div class="h-1 overflow-hidden rounded-full bg-slate-100"><div class="h-1 rounded-full {{ $color }}" style="width: {{ $val }}%"></div></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-4 md:w-36 md:flex-col md:items-end md:justify-between md:border-l md:border-t-0 md:pl-5 md:pt-0">
                            <div class="md:text-right">
                                <p class="text-xs text-slate-400">Skor</p>
                                <p class="text-3xl font-bold tabular-nums text-slate-900">{{ $task->priority_score !== null ? number_format((float) $task->priority_score, 0) : '—' }}</p>
                                @if ($task->priority_score !== null && abs((float) $task->priority_score - $b['score']) >= 1)
                                    <p class="text-[11px] text-slate-400" title="Skor berubah seiring waktu; klik Perbarui untuk menyimpan.">sekarang ≈ {{ number_format($b['score'], 0) }}</p>
                                @endif
                            </div>
                            <x-ui.button :href="route('mahasiswa.tasks.show', $task)" variant="secondary" size="sm" icon-right="arrow-right">Lihat Detail</x-ui.button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</x-app-layout>
