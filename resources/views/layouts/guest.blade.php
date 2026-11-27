{{-- Layout tamu: landing (polos) & auth (split: branding kiri, form kanan) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body @class(['min-h-full', 'bg-white' => ! $auth])>

@if ($auth)
    <div class="flex min-h-screen">
        {{-- Branding --}}
        <aside class="relative hidden w-1/2 overflow-hidden bg-primary-700 lg:flex lg:flex-col lg:justify-between xl:w-[45%]">
            <div class="absolute inset-0 bg-gradient-to-br from-primary-600 via-primary-700 to-indigo-900"></div>
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
            <div class="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-ai-600/30 blur-3xl"></div>

            <div class="relative p-10">
                <a href="{{ route('landing') }}">@include('partials.logo', ['dark' => true])</a>
            </div>

            <div class="relative space-y-8 px-10">
                <h2 class="max-w-md text-3xl font-bold leading-tight text-white">
                    Pahami materi, rencanakan tugas, dan belajar lebih terarah.
                </h2>

                {{-- Ilustrasi: kartu mini --}}
                <div class="max-w-md space-y-3">
                    <div class="rounded-xl bg-white/95 p-4 shadow-xl">
                        <div class="flex items-center gap-2 text-ai-700">
                            <span class="grid h-6 w-6 place-items-center rounded-md bg-ai-50">@svg('lucide-sparkles', 'h-3.5 w-3.5')</span>
                            <span class="text-xs font-semibold">Asisten Belajar</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-700">3NF menghilangkan ketergantungan transitif antar atribut non-kunci…</p>
                        <div class="mt-2 inline-flex items-center gap-1.5 rounded-md border border-ai-100 px-2 py-1 text-[11px] text-slate-600">
                            @svg('lucide-file-text', 'h-3 w-3 text-ai-600') Modul 3 — Normalisasi <b class="text-ai-700">hlm. 12</b>
                        </div>
                    </div>
                    <div class="ml-10 flex items-center gap-3 rounded-xl bg-white/95 p-4 shadow-xl">
                        <span class="grid h-9 w-9 place-items-center rounded-lg bg-red-50 text-danger">@svg('lucide-flag', 'h-4 w-4')</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">Laporan Algoritma A*</p>
                            <p class="text-xs font-medium text-danger">Deadline besok</p>
                        </div>
                        <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 ring-1 ring-red-200">Tinggi</span>
                    </div>
                </div>
            </div>

            <p class="relative p-10 text-sm text-primary-100">&copy; {{ date('Y') }} Asisten Akademik</p>
        </aside>

        {{-- Form --}}
        <main class="flex flex-1 flex-col bg-white">
            <div class="flex items-center justify-between p-6 lg:hidden">
                <a href="{{ route('landing') }}">@include('partials.logo')</a>
            </div>
            <div class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
                <div class="w-full max-w-md">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
@else
    {{ $slot }}
@endif

@include('partials.flash-toasts')
@stack('scripts')
</body>
</html>
