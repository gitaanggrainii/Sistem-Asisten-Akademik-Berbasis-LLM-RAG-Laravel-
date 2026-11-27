{{-- Lonceng notifikasi: badge jumlah belum dibaca + 5 notifikasi terbaru. Data dari view composer (AppServiceProvider). --}}
<x-ui.dropdown width="w-80 sm:w-96" content-classes="">
    <x-slot:trigger>
        <button type="button" class="relative rounded-full p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" aria-label="Notifikasi">
            @svg('lucide-bell', 'h-5 w-5')
            @if ($unreadNotificationCount > 0)
                <span class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-danger px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                    {{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}
                </span>
            @endif
        </button>
    </x-slot:trigger>

    <x-slot:content>
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-semibold text-slate-900">Notifikasi</p>
            @if ($unreadNotificationCount > 0)
                <form method="POST" action="{{ route('mahasiswa.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        <div class="scrollbar-thin max-h-96 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($latestNotifications as $notification)
                @include('mahasiswa.notifications.partials.item', ['notification' => $notification, 'compact' => true])
            @empty
                <x-ui.empty-state compact icon="bell-ring" title="Belum ada notifikasi" description="Pengingat deadline akan muncul di sini." />
            @endforelse
        </div>

        <a href="{{ route('mahasiswa.notifications.index') }}" class="block rounded-b-xl border-t border-slate-100 px-4 py-2.5 text-center text-sm font-semibold text-primary-600 hover:bg-slate-50">
            Lihat semua notifikasi
        </a>
    </x-slot:content>
</x-ui.dropdown>
