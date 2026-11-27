<x-app-layout title="Tambah Tugas">
    <div class="mb-5">
        <a href="{{ route('mahasiswa.tasks.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700">
            @svg('lucide-arrow-left', 'h-4 w-4') Kembali ke Tugas
        </a>
    </div>

    @include('mahasiswa.tasks.partials.form')
</x-app-layout>
