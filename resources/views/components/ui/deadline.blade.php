{{-- Deadline + sisa hari. Merah jika ≤ 2 hari, badge "Terlambat" jika lewat. --}}
@props(['task', 'withDate' => true])

<span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-x-2 gap-y-1 text-sm']) }}>
    @if ($withDate)
        <span @class(['inline-flex items-center gap-1.5', 'font-medium text-danger' => $task->is_urgent, 'text-slate-600' => ! $task->is_urgent])>
            @svg('lucide-calendar-clock', 'h-4 w-4 shrink-0 opacity-70')
            {{ $task->deadline->translatedFormat('d M Y, H.i') }}
        </span>
    @endif

    @if ($task->is_overdue)
        <x-ui.badge variant="danger" icon="triangle-alert">Terlambat</x-ui.badge>
    @elseif ($task->status !== \App\Enums\TaskStatus::Selesai)
        <span @class(['text-xs font-semibold', 'text-danger' => $task->is_urgent, 'text-slate-500' => ! $task->is_urgent])>
            {{ $task->days_left_label }}
        </span>
    @endif
</span>
