{{--
    Sidebar dipakai layout app (terang) & admin (gelap).
    $items: list of [label, route, icon, active pattern]
    $dark : bool
--}}
@php $dark = $dark ?? false; @endphp

<div @class([
    'flex h-full flex-col',
    'bg-slate-900' => $dark,
    'border-r border-slate-200 bg-white' => ! $dark,
])>
    <div class="flex h-16 shrink-0 items-center px-5">
        <a href="{{ auth()->user()->homeUrl() }}">
            @include('partials.logo', ['dark' => $dark])
        </a>
    </div>

    @if ($dark)
        <div class="px-5 pb-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-slate-300">
                @svg('lucide-shield-check', 'h-3.5 w-3.5') Panel Admin
            </span>
        </div>
    @endif

    <nav class="scrollbar-thin flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($items as [$label, $route, $icon, $pattern])
            @php $active = request()->routeIs($pattern); @endphp
            <a href="{{ route($route) }}"
               @class([
                   'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                   'bg-primary-50 text-primary-700' => $active && ! $dark,
                   'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $active && ! $dark,
                   'bg-white/10 text-white' => $active && $dark,
                   'text-slate-400 hover:bg-white/5 hover:text-white' => ! $active && $dark,
               ])
               @if ($active) aria-current="page" @endif>
                @svg('lucide-'.$icon, 'h-5 w-5 shrink-0 '.($active ? ($dark ? 'text-white' : 'text-primary-600') : ($dark ? 'text-slate-500 group-hover:text-slate-300' : 'text-slate-400 group-hover:text-slate-600')))
                <span class="truncate">{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    <div @class(['shrink-0 border-t p-3', 'border-white/10' => $dark, 'border-slate-200' => ! $dark])>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" @class([
                'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'text-slate-400 hover:bg-white/5 hover:text-white' => $dark,
                'text-slate-600 hover:bg-red-50 hover:text-red-600' => ! $dark,
            ])>
                @svg('lucide-log-out', 'h-5 w-5 shrink-0')
                Keluar
            </button>
        </form>
    </div>
</div>
