<x-guest-layout title="Masuk" auth>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke akunmu</h1>
        <p class="mt-2 text-sm text-slate-500">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-primary-600 hover:text-primary-700">Daftar sekarang</a>
        </p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <x-ui.input label="Username" name="username" icon="user" autocomplete="username" autofocus required placeholder="mis. gita" />

        <x-ui.input label="Password" name="password" type="password" icon="lock" autocomplete="current-password" required placeholder="••••••••" />

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="form-checkbox" @checked(old('remember'))>
            Ingat saya
        </label>

        <x-ui.button type="submit" class="w-full" size="lg">Masuk</x-ui.button>
    </form>

    @if (app()->isLocal())
        <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-xs text-slate-600">
            <p class="font-semibold text-slate-700">Akun demo (lingkungan lokal)</p>
            <p class="mt-1">Admin: <code class="font-mono">admin / admin123</code> · Mahasiswa: <code class="font-mono">gita / gita123</code></p>
        </div>
    @endif
</x-guest-layout>
