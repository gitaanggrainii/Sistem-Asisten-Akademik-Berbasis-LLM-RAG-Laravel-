<x-app-layout title="Rencana Belajar">
    @php
        $gridHeight = count($hours) * $hourHeight;
        $startHour = $hours[0];
        $nowMinutes = now()->hour * 60 + now()->minute;
        $nowTop = ($nowMinutes - $startHour * 60) / 60 * $hourHeight;
        $showNow = $nowTop >= 0 && $nowTop <= $gridHeight;
        $groupedSubtasks = $subtaskOptions->groupBy(fn ($s) => $s->task->title);
        $reopenManual = $errors->any() && old('_form') === 'manual';
        $defaultDate = $isCurrentWeek ? today()->toDateString() : $weekStart->toDateString();
    @endphp

    {{-- Toolbar --}}
    <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center rounded-lg border border-slate-200 bg-white shadow-sm">
                <a href="{{ route('mahasiswa.study-plan.index', ['week' => $prevWeek]) }}" class="rounded-l-lg p-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-700" aria-label="Minggu sebelumnya">@svg('lucide-chevron-left', 'h-4 w-4')</a>
                <a href="{{ route('mahasiswa.study-plan.index') }}" @class(['border-x border-slate-200 px-3.5 py-2 text-sm font-semibold hover:bg-slate-50', 'text-primary-600' => $isCurrentWeek, 'text-slate-700' => ! $isCurrentWeek])>Hari Ini</a>
                <a href="{{ route('mahasiswa.study-plan.index', ['week' => $nextWeek]) }}" class="rounded-r-lg p-2.5 text-slate-500 hover:bg-slate-50 hover:text-slate-700" aria-label="Minggu berikutnya">@svg('lucide-chevron-right', 'h-4 w-4')</a>
            </div>
            <div class="ml-1">
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}
                </h2>
                <p class="text-xs text-slate-500">{{ $plans->count() }} sesi · {{ str_replace('.', ',', (string) $totalHours) }} jam belajar terjadwal</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('mahasiswa.study-plan.generate') }}" x-data="{ loading: false }" x-on:submit="loading = true">
                @csrf
                <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
                <x-ui.button type="submit" variant="ai" icon="wand-sparkles" x-bind:disabled="loading">
                    <span x-text="loading ? 'Menyusun…' : 'Susun Rencana Otomatis'"></span>
                </x-ui.button>
            </form>
            <x-ui.button variant="secondary" icon="plus" x-data x-on:click="$dispatch('open-modal', 'study-plan-manual')">Sesi Manual</x-ui.button>
        </div>
    </div>

    {{-- Legenda --}}
    <div class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500">
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border-l-4 border-slate-400 bg-slate-100"></span> Jadwal kuliah</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border-l-4 border-indigo-500 bg-indigo-100"></span> Sesi belajar (warna MK)</span>
        <span class="inline-flex items-center gap-1.5">@svg('lucide-circle-check', 'h-3.5 w-3.5 text-success') Selesai</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-dashed border-danger"></span> Terlewat</span>
    </div>

    {{-- Kalender --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="scrollbar-thin overflow-x-auto">
            <div class="min-w-[58rem]">
                {{-- Header hari --}}
                <div class="grid grid-cols-[3.5rem_repeat(7,minmax(0,1fr))] border-b border-slate-200 bg-slate-50">
                    <div></div>
                    @foreach ($days as $day)
                        <div @class(['border-l border-slate-200 px-2 py-2.5 text-center', 'bg-primary-50' => $day->isToday()])>
                            <p @class(['text-xs font-medium uppercase', 'text-primary-600' => $day->isToday(), 'text-slate-500' => ! $day->isToday()])>{{ $day->translatedFormat('D') }}</p>
                            <p @class([
                                'mx-auto mt-0.5 grid h-8 w-8 place-items-center rounded-full text-sm font-bold',
                                'bg-primary-600 text-white' => $day->isToday(),
                                'text-slate-900' => ! $day->isToday(),
                            ])>{{ $day->format('j') }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Grid jam --}}
                <div class="grid grid-cols-[3.5rem_repeat(7,minmax(0,1fr))]">
                    <div class="relative" style="height: {{ $gridHeight }}px">
                        @foreach ($hours as $i => $hour)
                            <span class="absolute right-2 -translate-y-1/2 text-[11px] font-medium tabular-nums text-slate-400" style="top: {{ $i * $hourHeight }}px">
                                {{ $i > 0 ? str_pad($hour, 2, "0", STR_PAD_LEFT).".00" : "" }}
                            </span>
                        @endforeach
                    </div>

                    @foreach ($days as $dayIndex => $day)
                        @php $dayEvents = $events[$day->toDateString()] ?? collect(); @endphp
                        <div @class(['relative border-l border-slate-200', 'bg-primary-50/30' => $day->isToday()]) style="height: {{ $gridHeight }}px">
                            @foreach ($hours as $i => $hour)
                                <div class="absolute inset-x-0 border-t border-slate-100" style="top: {{ $i * $hourHeight }}px"></div>
                            @endforeach

                            @if ($day->isToday() && $showNow)
                                <div class="pointer-events-none absolute inset-x-0 z-10 flex items-center" style="top: {{ $nowTop }}px">
                                    <span class="-ml-1 h-2 w-2 rounded-full bg-danger"></span>
                                    <span class="h-px flex-1 bg-danger"></span>
                                </div>
                            @endif

                            @foreach ($dayEvents as $event)
                                @if ($event['type'] === 'class')
                                    <div class="absolute inset-x-1 overflow-hidden rounded-md border-l-4 border-slate-400 bg-slate-100 px-2 py-1 text-slate-600"
                                         style="top: {{ $event['top'] + 1 }}px; height: {{ $event['height'] }}px" title="{{ $event['title'] }} · {{ $event['meta'] }}">
                                        <p class="flex items-center gap-1 truncate text-[11px] font-semibold">@svg('lucide-school', 'h-3 w-3 shrink-0') {{ $event['title'] }}</p>
                                        <p class="truncate text-[10px] text-slate-500">{{ $event['meta'] }}</p>
                                    </div>
                                @else
                                    @php
                                        $plan = $event['plan'];
                                        $task = $plan->subtask->task;
                                        $palette = $task->course?->palette ?? \App\Enums\CourseColor::Indigo;
                                        $isDone = $plan->status === \App\Enums\StudyPlanStatus::Selesai;
                                        $isMissed = $plan->status === \App\Enums\StudyPlanStatus::Terlewat;
                                        $openUp = $event['top'] > $gridHeight / 2;
                                        $alignRight = $dayIndex >= 5;
                                    @endphp
                                    <div class="absolute inset-x-1 z-[5]" style="top: {{ $event['top'] + 1 }}px; height: {{ $event['height'] }}px"
                                         x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" :class="open && '!z-30'">
                                        <button type="button" x-on:click="open = ! open"
                                                @class([
                                                    'block h-full w-full overflow-hidden rounded-md border-l-4 px-2 py-1 text-left shadow-sm transition',
                                                    $palette->block(),
                                                    'opacity-60' => $isDone,
                                                    'outline-dashed outline-1 outline-danger' => $isMissed,
                                                ])>
                                            <p class="flex items-center gap-1 truncate text-[11px] font-semibold">
                                                @if ($isDone) @svg('lucide-circle-check', 'h-3 w-3 shrink-0 text-success') @endif
                                                <span class="truncate">{{ $plan->subtask->title }}</span>
                                            </p>
                                            <p class="truncate text-[10px] opacity-75">{{ $plan->time_range }} · {{ $task->course?->code ?? $task->course?->name ?? 'Tanpa MK' }}</p>
                                        </button>

                                        {{-- Popover --}}
                                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                                             @class([
                                                 'absolute z-30 w-72 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-xl',
                                                 'bottom-full mb-1.5' => $openUp,
                                                 'top-full mt-1.5' => ! $openUp,
                                                 'right-0' => $alignRight,
                                                 'left-0' => ! $alignRight,
                                             ])>
                                            <div class="flex items-start justify-between gap-2">
                                                <x-ui.course-label :course="$task->course" />
                                                <x-ui.badge :variant="$plan->status->badge()">{{ $plan->status->label() }}</x-ui.badge>
                                            </div>
                                            <p class="mt-2.5 font-semibold text-slate-900">{{ $plan->subtask->title }}</p>
                                            <a href="{{ route('mahasiswa.tasks.show', $task) }}" class="mt-0.5 block truncate text-xs text-primary-600 hover:underline">{{ $task->title }}</a>
                                            <dl class="mt-3 space-y-1.5 text-xs text-slate-600">
                                                <div class="flex items-center gap-2">@svg('lucide-calendar', 'h-3.5 w-3.5 text-slate-400') {{ $plan->date->translatedFormat('l, d F') }}</div>
                                                <div class="flex items-center gap-2">@svg('lucide-clock', 'h-3.5 w-3.5 text-slate-400') {{ $plan->time_range }}</div>
                                                <div class="flex items-center gap-2">@svg('lucide-flag', 'h-3.5 w-3.5 text-slate-400') Deadline tugas: {{ $task->deadline->translatedFormat('d M, H.i') }}</div>
                                            </dl>
                                            <div class="mt-4 flex gap-2">
                                                <form method="POST" action="{{ route('mahasiswa.study-plan.complete', $plan) }}" class="flex-1">
                                                    @csrf @method('PATCH')
                                                    <x-ui.button type="submit" size="sm" :variant="$isDone ? 'secondary' : 'primary'" icon="check" class="w-full">
                                                        {{ $isDone ? 'Batal Selesai' : 'Tandai Selesai' }}
                                                    </x-ui.button>
                                                </form>
                                                <form method="POST" action="{{ route('mahasiswa.study-plan.destroy', $plan) }}">
                                                    @csrf @method('DELETE')
                                                    <x-ui.button type="submit" size="sm" variant="danger-soft" icon="trash-2" aria-label="Hapus sesi">Hapus</x-ui.button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if ($plans->isEmpty())
        <x-ui.card class="mt-6">
            <x-ui.empty-state compact icon="calendar-plus" title="Belum ada sesi belajar minggu ini" description="Biarkan AI menyusun jadwal dari subtugas yang belum selesai, atau tambahkan sesi secara manual.">
                <x-ui.button variant="secondary" icon="plus" x-data x-on:click="$dispatch('open-modal', 'study-plan-manual')">Sesi Manual</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @endif

    {{-- Modal sesi manual --}}
    <x-ui.modal name="study-plan-manual" max-width="lg" :show="$reopenManual" title="Tambah sesi belajar" icon="calendar-plus"
                description="Jadwalkan waktu untuk mengerjakan satu subtugas.">
        <form method="POST" action="{{ route('mahasiswa.study-plan.store') }}">
            @csrf
            <input type="hidden" name="_form" value="manual">
            <div class="space-y-4 px-6 py-5">
                <div>
                    <label for="subtask_id" class="form-label">Subtugas <span class="text-danger">*</span></label>
                    <select id="subtask_id" name="subtask_id" required class="form-control @error('subtask_id') form-control-error @enderror">
                        <option value="">Pilih subtugas…</option>
                        @foreach ($groupedSubtasks as $taskTitle => $items)
                            <optgroup label="{{ $taskTitle }}">
                                @foreach ($items as $subtask)
                                    <option value="{{ $subtask->id }}" @selected(old('subtask_id') == $subtask->id)>
                                        {{ $subtask->title }}{{ $subtask->estimated_hours ? ' ('.rtrim(rtrim((string) $subtask->estimated_hours, '0'), '.').' jam)' : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('subtask_id')<p class="form-error">{{ $message }}</p>@enderror
                    @if ($subtaskOptions->isEmpty())
                        <p class="form-hint">Tidak ada subtugas yang belum selesai. <a href="{{ route('mahasiswa.tasks.index') }}" class="font-semibold text-primary-600">Kelola tugas</a>.</p>
                    @endif
                </div>
                <x-ui.input label="Tanggal" name="date" type="date" :value="$defaultDate" required />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Jam mulai" name="start_time" type="time" value="19:00" required />
                    <x-ui.input label="Jam selesai" name="end_time" type="time" value="20:00" required />
                </div>
            </div>
            <div class="flex justify-end gap-2 rounded-b-2xl border-t border-slate-100 bg-slate-50 px-6 py-4">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'study-plan-manual')">Batal</x-ui.button>
                <x-ui.button type="submit" icon="check">Simpan Sesi</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-app-layout>
