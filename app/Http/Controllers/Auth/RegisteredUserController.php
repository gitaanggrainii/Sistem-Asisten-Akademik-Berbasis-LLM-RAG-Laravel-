<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /** Pendaftar otomatis ber-role mahasiswa lalu diarahkan ke onboarding. */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'username' => $request->validated('username'),
            'nim' => $request->validated('nim'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => UserRole::Mahasiswa,
            'is_active' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('mahasiswa.onboarding.index')
            ->with('success', 'Akun berhasil dibuat. Yuk lengkapi profil akademikmu!');
    }
}
