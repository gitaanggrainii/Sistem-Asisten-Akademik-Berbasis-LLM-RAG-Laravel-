{{-- Layout mahasiswa --}}
@php
    $menu = [
        ['Dashboard', 'mahasiswa.dashboard', 'layout-dashboard', 'mahasiswa.dashboard'],
        ['Mata Kuliah', 'mahasiswa.courses.index', 'book-open', 'mahasiswa.courses.*'],
        ['Dokumen', 'mahasiswa.documents.index', 'file-text', 'mahasiswa.documents.*'],
        ['Asisten Belajar', 'mahasiswa.assistant.index', 'bot', 'mahasiswa.assistant.*'],
        ['Tugas', 'mahasiswa.tasks.index', 'list-checks', 'mahasiswa.tasks.*'],
        ['Prioritas', 'mahasiswa.priorities.index', 'flag', 'mahasiswa.priorities.*'],
        ['Rencana Belajar', 'mahasiswa.study-plan.index', 'calendar-days', 'mahasiswa.study-plan.*'],
        ['Pengaturan', 'mahasiswa.settings.index', 'settings', 'mahasiswa.settings.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-full">
<div x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false" class="min-h-screen">

    {{-- Drawer (mobile & tablet) --}}
    <div x-show="sidebarOpen" x-cloak class="relative z-50 lg:hidden" role="dialog" aria-modal="true">
        <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/50" x-on:click="sidebarOpen = false"></div>
        <div x-show="sidebarOpen"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
             class="fixed inset-y-0 left-0 w-72 max-w-[85vw]">
            @include('layouts.partials.sidebar', ['items' => $menu, 'dark' => false])
            <button type="button" x-on:click="sidebarOpen = false" class="absolute right-3 top-4 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Tutup menu">
                @svg('lucide-x', 'h-5 w-5')
            </button>
        </div>
    </div>

    {{-- Sidebar desktop --}}
    <aside class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col">
        @include('layouts.partials.sidebar', ['items' => $menu, 'dark' => false])
    </aside>

    <div class="lg:pl-64">
        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button type="button" x-on:click="sidebarOpen = true" class="-ml-1 rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                @svg('lucide-menu', 'h-5 w-5')
            </button>

            <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-slate-900 sm:text-lg">{{ $title }}</h1>

            <div class="flex items-center gap-1 sm:gap-2">
                @include('layouts.partials.notification-bell')
                <span class="mx-1 hidden h-6 w-px bg-slate-200 sm:block"></span>
                @include('layouts.partials.user-menu', ['settingsRoute' => 'mahasiswa.settings.index'])
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {{ $slot }}
        </main>
    </div>
</div>

@include('partials.flash-toasts')
@stack('scripts')
</body>
</html>
