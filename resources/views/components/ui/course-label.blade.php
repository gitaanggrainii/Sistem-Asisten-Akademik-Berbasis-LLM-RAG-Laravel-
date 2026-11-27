{{-- Label mata kuliah berwarna. $course boleh null. --}}
@props(['course' => null, 'short' => false])

@if ($course)
    <span {{ $attributes->merge(['class' => 'inline-flex max-w-full items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$course->palette->soft()]) }} title="{{ $course->name }}">
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $course->palette->solid() }}"></span>
        <span class="truncate">{{ $short && $course->code ? $course->code : $course->name }}</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500']) }}>Tanpa MK</span>
@endif
