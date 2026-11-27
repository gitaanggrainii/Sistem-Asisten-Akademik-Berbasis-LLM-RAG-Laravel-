{{-- Badge prioritas dari priority_score: ≥70 Tinggi, 40–69 Sedang, <40 Rendah. --}}
@props(['task', 'showScore' => false])

@php $level = $task->priority_level; @endphp

@if ($level)
    <x-ui.badge :variant="$level->badge()" dot {{ $attributes }}>
        {{ $level->label() }}@if ($showScore) · {{ number_format((float) $task->priority_score, 0) }}@endif
    </x-ui.badge>
@else
    <x-ui.badge variant="neutral" {{ $attributes }}>Belum dinilai</x-ui.badge>
@endif
