{{-- Sumber jawaban AI: judul dokumen + halaman. --}}
@props([
    'title',
    'page' => null,
    'href' => null,
])

@php
    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif title="{{ $title }}{{ $page ? ' — halaman '.$page : '' }}"
    {{ $attributes->merge(['class' => 'inline-flex max-w-full items-center gap-1.5 rounded-md border border-ai-100 bg-white px-2 py-1 text-xs text-slate-600 transition hover:border-ai-600/40 hover:text-ai-700']) }}>
    @svg('lucide-file-text', 'h-3.5 w-3.5 shrink-0 text-ai-600')
    <span class="truncate">{{ $title }}</span>
    @if ($page)
        <span class="shrink-0 font-semibold text-ai-700">hlm. {{ $page }}</span>
    @endif
</{{ $tag }}>
