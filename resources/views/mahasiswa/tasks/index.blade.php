<x-app-layout title="Tugas">
    @php
        $tabs = collect([['label' => 'Semua', 'value' => null, 'count' => $totalCount]])
            ->concat(collect($statuses)->map(fn ($s) => ['label' => $s->label(), 'value' => $s->value, 'count' => (int) ($counts[$s->value] ?? 0)]));
        $query = fn (array $extra) => array_filter(array_merge(['status' => $status?->value, 'course_id' => $courseId, 'sort' => $sort], $extra), fn ($v) => $v !== null && $v !== '');
    @endphp

    <x-ui.page-header description="Semua tugas kuliahmu, lengkap dengan progres subtugas dan prioritas.">
        <x-slot:actions>
            <x-ui.button :href="route('mahasiswa.priorities.index')" variant="secondary" icon="flag">Lihat Prioritas</x-ui.button>
            <x-ui.button :href="route('mahasiswa.tasks.create')" icon="plus">Tambah Tugas</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        {{-- Tab status + filter --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 px-4 pt-3 lg:flex-row lg:items-end lg:justify-between">
            <nav class="scrollbar-thin -mb-px flex gap-1 overflow-x-auto" aria-label="Status tugas">
                @foreach ($tabs as $tab)
                    @php $active = ($status?->value) === $tab['value']; @endphp
                    <a href="{{ route('mahasiswa.tasks.index', $query(['status' => $tab['value']])) }}"
                       @class([
                           'flex shrink-0 items-center gap-2 border-b-2 px-3 pb-3 pt-1 text-sm font-medium transition',
                           'border-primary-600 text-primary-700' => $active,
                           'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' => ! $active,
                       ])>
                        {{ $tab['label'] }}
                        <span @class(['rounded-full px-2 py-0.5 text-xs', 'bg-primary-100 text-primary-700' => $active, 'bg-slate-100 text-slate-600' => ! $active])>{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" class="flex flex-wrap gap-2 pb-3">
                @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
                <select name="course_id" onchange="this.form.submit()" class="form-control form-control-sm w-auto py-1.5" aria-label="Filter mata kuliah">
                    <option value="">Semua MK</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected($courseId == $course->id)>{{ $course->name }}</option>
                    @endforeach
                </select>
                <select name="sort" onchange="this.form.submit()" class="form-control form-control-sm w-auto py-1.5" aria-label="Urutkan">
                    <option value="deadline" @selected($sort === 'deadline')>Urut: Deadline terdekat</option>
                    <option value="priority" @selected($sort === 'priority')>Urut: Prioritas tertinggi</option>
                </select>
                <noscript><x-ui.button type="submit" size="sm" variant="secondary">Terapkan</x-ui.button></noscript>
            </form>
        </div>

        @if ($tasks->isEmpty())
            @if ($totalCount === 0)
                <x-ui.empty-state icon="list-checks" title="Belum ada tugas" description="Catat tugas secara manual atau isi otomatis dari dokumen soal dengan bantuan AI.">
                    <x-ui.button :href="route('mahasiswa.tasks.create')" icon="plus">Tambah Tugas</x-ui.button>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state icon="filter-x" title="Tidak ada tugas di filter ini" description="Coba pilih status atau mata kuliah lain.">
                    <x-ui.button :href="route('mahasiswa.tasks.index')" variant="secondary">Reset filter</x-ui.button>
                </x-ui.empty-state>
            @endif
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($tasks as $task)
                    @php $isDone = $task->status === \App\Enums\TaskStatus::Selesai; @endphp
                    <li class="group relative flex flex-col gap-3 px-4 py-4 transition hover:bg-slate-50/70 md:flex-row md:items-center md:gap-6">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start gap-3">
                                <span @class([
                                    'mt-1 grid h-5 w-5 shrink-0 place-items-center rounded-full border-2',
                                    'border-success bg-success text-white' => $isDone,
                                    'border-blue-400' => $task->status === \App\Enums\TaskStatus::Dikerjakan,
                                    'border-slate-300' => $task->status === \App\Enums\TaskStatus::BelumMulai,
                                ]) title="{{ $task->status->label() }}">
                                    @if ($isDone) @svg('lucide-check', 'h-3 w-3') @endif
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('mahasiswa.tasks.show', $task) }}" @class([
                                        'font-semibold hover:text-primary-600 after:absolute after:inset-0 md:after:content-none',
                                        'text-slate-400 line-through' => $isDone,
                                        'text-slate-900' => ! $isDone,
                                    ])>{{ $task->title }}</a>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                        <x-ui.course-label :course="$task->course" />
                                        <x-ui.deadline :task="$task" class="text-xs" />
                                        @if ($task->weight)
                                            <span class="inline-flex items-center gap-1 text-xs text-slate-500">@svg('lucide-percent', 'h-3.5 w-3.5') Bobot {{ $task->weight }}%</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 pl-8 md:pl-0">
                            <div class="w-36">
                                <div class="mb-1 flex justify-between text-[11px] text-slate-500">
                                    <span>{{ $task->subtasks->where('is_done', true)->count() }}/{{ $task->subtasks->count() }} subtugas</span>
                                </div>
                                <x-ui.progress :value="$task->progress_percent" :color="$isDone ? 'bg-success' : 'bg-primary-600'" label />
                            </div>
                            <div class="w-28 shrink-0"><x-ui.priority-badge :task="$task" /></div>

                            <div class="relative z-10">
                                <x-ui.dropdown width="w-44">
                                    <x-slot:trigger>
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Menu tugas">
                                            @svg('lucide-more-vertical', 'h-5 w-5')
                                        </button>
                                    </x-slot:trigger>
                                    <x-slot:content>
                                        <x-ui.dropdown-item :href="route('mahasiswa.tasks.show', $task)" icon="eye">Lihat detail</x-ui.dropdown-item>
                                        <x-ui.dropdown-item :href="route('mahasiswa.tasks.edit', $task)" icon="pencil">Edit</x-ui.dropdown-item>
                                        <x-ui.dropdown-item icon="trash-2" danger
                                            x-on:click="$dispatch('open-modal', { name: 'task-delete', title: {{ Js::from($task->title) }}, action: {{ Js::from(route('mahasiswa.tasks.destroy', $task)) }} })">Hapus</x-ui.dropdown-item>
                                    </x-slot:content>
                                </x-ui.dropdown>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @include('mahasiswa.tasks.partials.delete-modal')
</x-app-layout>
