<x-guest-layout title="Daftar" auth>
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat akun mahasiswa</h1>
        <p class="mt-2 text-sm text-slate-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:text-primary-700">Masuk</a>
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-4">
        @csrf

        <x-ui.input label="Nama lengkap" name="name" autocomplete="name" autofocus required placeholder="Nama sesuai KTM" />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input label="Username" name="username" icon="at-sign" autocomplete="username" required placeholder="huruf, angka, - atau _" />
            <x-ui.input label="NIM" name="nim" icon="hash" inputmode="numeric" required placeholder="2200000001" />
        </div>

        <x-ui.input label="Email" name="email" type="email" icon="mail" autocomplete="email" required placeholder="nama@kampus.ac.id" />

        <x-ui.input label="Password" name="password" type="password" icon="lock" autocomplete="new-password" required hint="Minimal 8 karakter." />

        <x-ui.input label="Konfirmasi password" name="password_confirmation" type="password" icon="lock" autocomplete="new-password" required />

        <x-ui.button type="submit" class="w-full" size="lg">Daftar</x-ui.button>

        <p class="text-center text-xs text-slate-500">Setelah mendaftar, kamu akan diminta melengkapi data akademik singkat.</p>
    </form>
</x-guest-layout>
