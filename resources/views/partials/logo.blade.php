{{-- Logo aplikasi. $dark = true untuk latar gelap. --}}
@php $dark = $dark ?? false; @endphp
<span class="flex items-center gap-2.5">
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-primary-600 text-white shadow-sm">
        @svg('lucide-graduation-cap', 'h-5 w-5')
    </span>
    <span class="leading-tight">
        <span @class(['block text-sm font-bold', 'text-white' => $dark, 'text-slate-900' => ! $dark])>Asisten Akademik</span>
        <span @class(['block text-[11px] font-medium', 'text-slate-400' => $dark, 'text-slate-500' => ! $dark])>Belajar lebih terarah</span>
    </span>
</span>
