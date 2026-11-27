{{-- Satu item notifikasi. $compact = true untuk dropdown lonceng. --}}
@php
    $compact = $compact ?? false;
    $data = $notification->data;
    $unread = $notification->read_at === null;
    $icon = $data['icon'] ?? 'bell';
@endphp

<a href="{{ route('mahasiswa.notifications.open', $notification->id) }}"
   @class([
       'flex items-start gap-3 transition hover:bg-slate-50',
       'px-4 py-3' => $compact,
       'px-5 py-4' => ! $compact,
       'bg-primary-50/40' => $unread,
   ])>
    <span @class([
        'grid shrink-0 place-items-center rounded-full',
        'h-9 w-9' => $compact,
        'h-10 w-10' => ! $compact,
        'bg-primary-100 text-primary-600' => $unread,
        'bg-slate-100 text-slate-400' => ! $unread,
    ])>@svg('lucide-'.$icon, 'h-4 w-4')</span>
    <span class="min-w-0 flex-1">
        <span @class(['block text-sm', 'font-semibold text-slate-900' => $unread, 'font-medium text-slate-700' => ! $unread, 'truncate' => $compact])>{{ $data['title'] ?? 'Notifikasi' }}</span>
        @if (! empty($data['message']))
            <span @class(['mt-0.5 block text-xs text-slate-500', 'line-clamp-2' => $compact])>{{ $data['message'] }}</span>
        @endif
        <span class="mt-1 block text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
    </span>
    @if ($unread)
        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary-600" aria-label="Belum dibaca"></span>
    @endif
</a>
