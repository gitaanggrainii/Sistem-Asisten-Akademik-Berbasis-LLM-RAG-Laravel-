<x-app-layout title="Dashboard">
    @php
        $hour = now()->hour;
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };
    @endphp

    {{-- Sapaan --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $greeting }}, {{ strtok($user->name, ' ') }} 👋</h2>
            <p class="mt-1 text-sm text-slate-500">
                @if ($stats['due_this_week'] > 0)
                    Ada <span class="font-semibold text-slate-700">{{ $stats['due_this_week'] }} tugas</span> dengan deadline minggu ini. Semangat!
                @else
                    Tidak ada deadline minggu ini. Waktu yang pas untuk mencicil tugas besar.
                @endif
            </p>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat-card label="Tugas aktif" :value="$stats['active']" icon="list-todo" tone="primary" />
        <x-ui.stat-card label="Deadline minggu ini" :value="$stats['due_this_week']" icon="calendar-clock" tone="danger" />
        <x-ui.stat-card label="Tugas selesai" :value="$stats['done']" icon="circle-check" tone="success" />
        <x-ui.stat-card label="Progres keseluruhan" :value="$stats['progress'].'%'" icon="trending-up" tone="ai">
            <x-ui.progress :value="$stats['progress']" color="bg-ai-600" class="mt-1" />
        </x-ui.stat-card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Rencana hari ini --}}
            <x-ui.card title="Rencana Hari Ini" :description="now()->translatedFormat('l, d F')" icon="calendar-check" :padding="false">
                <x-slot:actions>
                    <x-ui.button :href="route('mahasiswa.study-plan.index')" variant="ghost" size="sm" icon-right="arrow-right">Kalender</x-ui.button>
                </x-slot:actions>

                @if ($todayPlans->isEmpty())
                    <x-ui.empty-state compact icon="calendar-days" title="Belum ada rencana hari ini" description="Susun rencana belajar agar tugas tercicil setiap hari.">
                        <x-ui.button :href="route('mahasiswa.study-plan.index')" size="sm" icon="wand-sparkles">Susun Rencana</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($todayPlans as $plan)
                            @php $done = $plan->status === \App\Enums\StudyPlanStatus::Selesai; @endphp
                            <li class="flex items-center gap-4 px-5 py-3.5">
                                <form method="POST" action="{{ route('mahasiswa.study-plan.complete', $plan) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" @class([
                                        'grid h-5 w-5 place-items-center rounded-md border-2 transition',
                                        'border-primary-600 bg-primary-600 text-white' => $done,
                                        'border-slate-300 hover:border-primary-500' => ! $done,
                                    ]) aria-label="{{ $done ? 'Tandai belum selesai' : 'Tandai selesai' }}">
                                        @if ($done) @svg('lucide-check', 'h-3.5 w-3.5') @endif
                                    </button>
                                </form>
                                <div class="min-w-0 flex-1">
                                    <p @class(['truncate text-sm font-medium', 'text-slate-400 line-through' => $done, 'text-slate-900' => ! $done])>
                                        {{ $plan->subtask->title }}
                                    </p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">{{ $plan->subtask->task->title }}</p>
                                </div>
                                <div class="hidden shrink-0 sm:block">
                                    <x-ui.course-label :course="$plan->subtask->task->course" short />
                                </div>
                                <span class="shrink-0 text-xs font-semibold tabular-nums text-slate-600">{{ $plan->time_range }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            {{-- Deadline terdekat --}}
            <x-ui.card title="Deadline Terdekat" description="5 tugas dengan tenggat paling dekat" icon="alarm-clock" icon-tone="danger" :padding="false">
                <x-slot:actions>
                    <x-ui.button :href="route('mahasiswa.tasks.index')" variant="ghost" size="sm" icon-right="arrow-right">Semua tugas</x-ui.button>
                </x-slot:actions>

                @if ($upcoming->isEmpty())
                    <x-ui.empty-state compact icon="party-popper" title="Tidak ada deadline mendatang" description="Semua tugas sudah beres atau belum ada tugas yang dicatat.">
                        <x-ui.button :href="route('mahasiswa.tasks.create')" size="sm" icon="plus">Tambah Tugas</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($upcoming as $task)
                            <li>
                                <a href="{{ route('mahasiswa.tasks.show', $task) }}" class="flex flex-col gap-2 px-5 py-3.5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:gap-4">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ $task->title }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-2">
                                            <x-ui.course-label :course="$task->course" short />
                                            <x-ui.deadline :task="$task" class="text-xs" />
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <x-ui.progress :value="$task->progress_percent" class="w-24" label />
                                        <x-ui.priority-badge :task="$task" />
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            {{-- Aksi cepat --}}
            <x-ui.card title="Aksi Cepat" icon="zap" icon-tone="accent">
                <div class="grid gap-2">
                    @foreach ([
                        ['Upload Dokumen', 'Materi atau soal tugas (PDF)', 'upload-cloud', route('mahasiswa.documents.index').'?upload=1', 'bg-primary-50 text-primary-600'],
                        ['Tambah Tugas', 'Catat tugas & subtugas baru', 'plus', route('mahasiswa.tasks.create'), 'bg-accent-100 text-amber-700'],
                        ['Tanya Asisten', 'Diskusikan materi dengan AI', 'sparkles', route('mahasiswa.assistant.index'), 'bg-ai-50 text-ai-600'],
                    ] as [$label, $sub, $icon, $href, $tone])
                        <a href="{{ $href }}" class="group flex items-center gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-primary-200 hover:bg-primary-50/40">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg {{ $tone }}">@svg('lucide-'.$icon, 'h-5 w-5')</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-900">{{ $label }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $sub }}</span>
                            </span>
                            @svg('lucide-chevron-right', 'h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-primary-500')
                        </a>
                    @endforeach
                </div>
            </x-ui.card>

            {{-- Progres per MK --}}
            <x-ui.card title="Progres per Mata Kuliah" icon="book-open">
                @if ($courseProgress->isEmpty())
                    <x-ui.empty-state compact icon="book-open" title="Belum ada mata kuliah">
                        <x-ui.button :href="route('mahasiswa.courses.index')" size="sm" icon="plus">Tambah MK</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <ul class="space-y-4">
                        @foreach ($courseProgress as $row)
                            <li>
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <span class="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-700">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $row['course']->palette->solid() }}"></span>
                                        <span class="truncate">{{ $row['course']->name }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs text-slate-500">{{ $row['done_count'] }}/{{ $row['task_count'] }} tugas</span>
                                </div>
                                <x-ui.progress :value="$row['progress']" :color="$row['course']->palette->solid()" size="md" label />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
