<x-app-layout title="Edit Tugas">
    <div class="mb-5">
        <a href="{{ route('mahasiswa.tasks.show', $task) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            @svg('lucide-arrow-left', 'h-4 w-4') Kembali ke detail tugas
        </a>
    </div>

    @include('mahasiswa.tasks.partials.form')
</x-app-layout>
