<x-guest-layout title="Asisten Akademik Berbasis AI">
    @php
        $features = [
            ['icon' => 'bot', 'tone' => 'bg-ai-50 text-ai-600', 'title' => 'Asisten Belajar', 'text' => 'Tanya apa saja tentang materi kuliahmu. Jawaban disusun dari dokumen yang kamu unggah, lengkap dengan sumber halaman.'],
            ['icon' => 'wand-sparkles', 'tone' => 'bg-primary-50 text-primary-600', 'title' => 'Ekstraksi Tugas Otomatis', 'text' => 'Unggah soal tugas, AI akan mengambil deadline, deliverable, dan kriteria penilaian secara otomatis.'],
            ['icon' => 'flag', 'tone' => 'bg-red-50 text-danger', 'title' => 'Prioritas Cerdas', 'text' => 'Urutan pengerjaan tugas berdasarkan kedekatan deadline, bobot nilai, dan sisa beban kerja, beserta alasannya.'],
            ['icon' => 'calendar-days', 'tone' => 'bg-accent-100 text-amber-700', 'title' => 'Rencana Belajar', 'text' => 'Susun jadwal belajar mingguan yang menyesuaikan jadwal kuliah dan waktu luangmu.'],
        ];
        $steps = [
            ['icon' => 'upload-cloud', 'title' => 'Unggah materi & soal', 'text' => 'Masukkan PDF materi kuliah dan soal tugas ke dalam mata kuliah masing-masing.'],
            ['icon' => 'sparkles', 'title' => 'AI memproses dokumen', 'text' => 'Dokumen dipecah dan diindeks sehingga bisa ditanyakan, dan soal tugas diekstrak otomatis.'],
            ['icon' => 'target', 'title' => 'Belajar lebih terarah', 'text' => 'Tanya asisten, ikuti rekomendasi prioritas, dan jalankan rencana belajar harianmu.'],
        ];
    @endphp

    {{-- Navbar --}}
    <header x-data="{ scrolled: false }" x-on:scroll.window="scrolled = window.scrollY > 8"
            :class="scrolled ? 'border-slate-200 bg-white/90 backdrop-blur' : 'border-transparent bg-white'"
            class="sticky top-0 z-40 border-b transition">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('landing') }}">@include('partials.logo')</a>
            <nav class="flex items-center gap-2">
                <a href="#fitur" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 md:block">Fitur</a>
                <a href="#cara-kerja" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 md:block">Cara Kerja</a>
                @auth
                    <x-ui.button :href="auth()->user()->homeUrl()" size="sm" icon-right="arrow-right">Buka Aplikasi</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm">Masuk</x-ui.button>
                    <x-ui.button :href="route('register')" size="sm">Daftar</x-ui.button>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section class="relative overflow-hidden">
            <div class="absolute inset-x-0 top-0 -z-10 h-[34rem] bg-gradient-to-b from-primary-50 to-white"></div>
            <div class="absolute -right-32 top-10 -z-10 h-72 w-72 rounded-full bg-ai-100/60 blur-3xl"></div>

            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-2 lg:pt-20">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-ai-100 bg-white px-3 py-1 text-xs font-semibold text-ai-700 shadow-sm">
                        @svg('lucide-sparkles', 'h-3.5 w-3.5') Didukung LLM & RAG
                    </span>
                    <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-5xl">
                        Asisten akademik yang <span class="text-primary-600">paham materi kuliahmu</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">
                        Tanya jawab langsung dari dokumen kuliah, ekstrak soal tugas otomatis, dan dapatkan rencana belajar yang realistis, semuanya dalam satu tempat.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <x-ui.button :href="route('register')" size="lg" icon-right="arrow-right">Mulai Sekarang</x-ui.button>
                        <x-ui.button :href="route('login')" variant="secondary" size="lg">Masuk</x-ui.button>
                    </div>
                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-500">
                        <span class="inline-flex items-center gap-1.5">@svg('lucide-circle-check', 'h-4 w-4 text-success') Gratis untuk mahasiswa</span>
                        <span class="inline-flex items-center gap-1.5">@svg('lucide-circle-check', 'h-4 w-4 text-success') Jawaban dengan sumber</span>
                    </div>
                </div>

                {{-- Mockup UI --}}
                <div class="relative">
                    <div class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-primary-600/5">
                        <div class="flex items-center gap-1.5 border-b border-slate-100 px-3 py-2.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-300"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-300"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-green-300"></span>
                            <span class="ml-3 text-xs font-medium text-slate-400">Asisten Belajar · Basis Data Lanjut</span>
                        </div>
                        <div class="space-y-4 p-4 sm:p-5">
                            <div class="flex justify-end">
                                <div class="max-w-[80%] rounded-2xl rounded-br-md bg-primary-600 px-4 py-2.5 text-sm text-white">
                                    Apa beda 2NF dan 3NF?
                                </div>
                            </div>
                            <div class="max-w-[90%] rounded-2xl rounded-bl-md border border-ai-100 bg-ai-50 p-4">
                                <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-ai-700">
                                    @svg('lucide-sparkles', 'h-3.5 w-3.5') Asisten
                                </div>
                                <p class="text-sm leading-relaxed text-slate-700"><b>2NF</b> menghilangkan ketergantungan parsial, sedangkan <b>3NF</b> menghilangkan ketergantungan transitif antar atribut non-kunci.</p>
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <span class="inline-flex items-center gap-1 rounded-md border border-ai-100 bg-white px-2 py-1 text-[11px] text-slate-600">@svg('lucide-file-text', 'h-3 w-3 text-ai-600') Modul 3 <b class="text-ai-700">hlm. 12</b></span>
                                    <span class="inline-flex items-center gap-1 rounded-md border border-ai-100 bg-white px-2 py-1 text-[11px] text-slate-600">@svg('lucide-file-text', 'h-3 w-3 text-ai-600') Modul 3 <b class="text-ai-700">hlm. 15</b></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="absolute -bottom-8 -left-4 hidden w-64 rounded-xl border border-slate-200 bg-white p-4 shadow-lg sm:block">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Prioritas hari ini</p>
                        <div class="mt-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-slate-800">Laporan A*</span>
                                <span class="rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-700 ring-1 ring-red-200">Tinggi</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-slate-800">CRUD Laravel</span>
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 ring-1 ring-amber-200">Sedang</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fitur --}}
        <section id="fitur" class="scroll-mt-20 bg-slate-50 py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold text-primary-600">Fitur</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Semua yang kamu butuhkan untuk kuliah</h2>
                    <p class="mt-3 text-slate-600">Dari memahami materi sampai menyelesaikan tugas tepat waktu.</p>
                </div>
                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($features as $feature)
                        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                            <span class="grid h-11 w-11 place-items-center rounded-xl {{ $feature['tone'] }}">
                                @svg('lucide-'.$feature['icon'], 'h-5 w-5')
                            </span>
                            <h3 class="mt-4 font-semibold text-slate-900">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $feature['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Cara kerja --}}
        <section id="cara-kerja" class="scroll-mt-20 py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-semibold text-primary-600">Cara Kerja</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Tiga langkah sederhana</h2>
                </div>
                <ol class="mt-12 grid gap-6 md:grid-cols-3">
                    @foreach ($steps as $i => $step)
                        <li class="relative rounded-xl border border-slate-200 bg-white p-6">
                            <span class="absolute -top-3 left-6 rounded-full bg-primary-600 px-2.5 py-0.5 text-xs font-bold text-white">Langkah {{ $i + 1 }}</span>
                            <span class="grid h-11 w-11 place-items-center rounded-xl bg-primary-50 text-primary-600">
                                @svg('lucide-'.$step['icon'], 'h-5 w-5')
                            </span>
                            <h3 class="mt-4 font-semibold text-slate-900">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-16 overflow-hidden rounded-2xl bg-primary-600 px-6 py-12 text-center sm:px-12">
                    <h2 class="text-2xl font-bold text-white sm:text-3xl">Siap belajar lebih terarah?</h2>
                    <p class="mx-auto mt-3 max-w-xl text-primary-100">Buat akun dalam satu menit dan mulai unggah materi kuliahmu.</p>
                    <div class="mt-6 flex justify-center">
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-primary-700 shadow-sm hover:bg-primary-50">
                            Daftar Gratis @svg('lucide-arrow-right', 'h-4 w-4')
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 sm:flex-row sm:px-6">
            @include('partials.logo')
            <p class="text-sm text-slate-500">&copy; {{ date('Y') }} Asisten Akademik. Dibuat untuk mahasiswa Indonesia.</p>
        </div>
    </footer>
</x-guest-layout>
