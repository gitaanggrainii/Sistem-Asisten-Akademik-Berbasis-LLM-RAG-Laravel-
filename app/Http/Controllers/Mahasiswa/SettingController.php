<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\Weekday;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\UpdateAccountRequest;
use App\Http\Requests\Mahasiswa\UpdateNotificationSettingsRequest;
use App\Http\Requests\Mahasiswa\UpdatePasswordRequest;
use App\Http\Requests\Mahasiswa\UpdateProfileRequest;
use App\Http\Requests\Mahasiswa\UpdateStudySlotsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const TABS = ['profil', 'akun', 'waktu', 'notifikasi'];

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'profil';

        return view('mahasiswa.settings.index', [
            'user' => $request->user(),
            'tab' => $tab,
            'slots' => $request->user()->studySlots()->orderBy('day')->orderBy('start_time')->get(),
            'days' => Weekday::cases(),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        // TODO: implementasi — $request->user()->update($request->validated())
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function updateAccount(UpdateAccountRequest $request): RedirectResponse
    {
        // TODO: implementasi — update email
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        // TODO: implementasi — update password (cast 'hashed' di model)
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function updateStudySlots(UpdateStudySlotsRequest $request): RedirectResponse
    {
        // TODO: implementasi — hapus slot lama, buat ulang dari $request->validated('slots')
        return back()->with('info', 'Fitur akan segera tersedia.');
    }

    public function updateNotifications(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        // TODO: implementasi — update notify_h3 & notify_h1
        return back()->with('info', 'Fitur akan segera tersedia.');
    }
}
