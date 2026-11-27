<x-app-layout title="Notifikasi">
    <x-ui.page-header :description="$unreadCount > 0 ? $unreadCount.' notifikasi belum dibaca.' : 'Semua notifikasi sudah dibaca.'">
        <x-slot:actions>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('mahasiswa.notifications.read-all') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" icon="check-check">Tandai semua dibaca</x-ui.button>
                </form>
            @endif
            <x-ui.button :href="route('mahasiswa.settings.index', ['tab' => 'notifikasi'])" variant="ghost" icon="settings">Atur pengingat</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padding="false" class="max-w-3xl">
        @if ($notifications->isEmpty())
            <x-ui.empty-state icon="bell-ring" title="Belum ada notifikasi" description="Pengingat deadline H-3 dan H-1 serta status dokumen akan muncul di sini.">
                <x-ui.button :href="route('mahasiswa.tasks.index')" variant="secondary" icon="list-checks">Lihat Tugas</x-ui.button>
            </x-ui.empty-state>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($notifications as $notification)
                    @include('mahasiswa.notifications.partials.item', ['notification' => $notification])
                @endforeach
            </div>
        @endif

        @if ($notifications->hasPages())
            <x-slot:footer>{{ $notifications->links() }}</x-slot:footer>
        @endif
    </x-ui.card>
</x-app-layout>
