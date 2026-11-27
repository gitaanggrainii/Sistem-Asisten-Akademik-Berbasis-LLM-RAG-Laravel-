{{-- Judul halaman ada di topbar; komponen ini untuk deskripsi + tombol aksi utama. --}}
@props([
    'title' => null,
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($title)
            <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ $title }}</h2>
        @endif
        @if ($description)
            <p @class(['text-sm text-slate-500', 'mt-1' => $title])>{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
