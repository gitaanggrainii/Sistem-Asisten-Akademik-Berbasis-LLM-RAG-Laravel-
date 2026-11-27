{{-- Avatar + dropdown (Pengaturan, Keluar). $settingsRoute: nama route pengaturan. --}}
@php $user = auth()->user(); @endphp

<x-ui.dropdown width="w-60">
    <x-slot:trigger>
        <button type="button" class="flex items-center gap-2 rounded-full p-0.5 pr-2 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" aria-label="Menu akun">
            <span class="grid h-9 w-9 place-items-center rounded-full bg-primary-600 text-sm font-semibold text-white">{{ $user->initials }}</span>
            <span class="hidden text-left md:block">
                <span class="block max-w-[10rem] truncate text-sm font-semibold leading-tight text-slate-900">{{ $user->name }}</span>
                <span class="block text-xs leading-tight text-slate-500">{{ $user->role->label() }}</span>
            </span>
            @svg('lucide-chevron-down', 'hidden h-4 w-4 text-slate-400 md:block')
        </button>
    </x-slot:trigger>

    <x-slot:content>
        <div class="border-b border-slate-100 px-3.5 py-3">
            <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
            <p class="truncate text-xs text-slate-500">{{ '@'.$user->username }} · {{ $user->email }}</p>
        </div>
        <div class="py-1">
            <x-ui.dropdown-item :href="route($settingsRoute)" icon="settings">Pengaturan</x-ui.dropdown-item>
        </div>
        <div class="border-t border-slate-100 py-1">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-ui.dropdown-item type="submit" icon="log-out" danger>Keluar</x-ui.dropdown-item>
            </form>
        </div>
    </x-slot:content>
</x-ui.dropdown>
