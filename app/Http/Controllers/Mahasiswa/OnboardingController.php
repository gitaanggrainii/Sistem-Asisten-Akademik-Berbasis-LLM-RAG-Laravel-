<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\CourseColor;
use App\Enums\Weekday;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\OnboardingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->isOnboarded()) {
            return redirect()->route('mahasiswa.dashboard');
        }

        return view('mahasiswa.onboarding.index', [
            'user' => $request->user(),
            'colors' => CourseColor::cases(),
            'days' => Weekday::cases(),
        ]);
    }

    public function store(OnboardingRequest $request): RedirectResponse
    {
        // TODO: implementasi
        //  - update prodi & semester user
        //  - buat courses + class_schedules dari $request->validated('courses')
        //  - buat study_slots dari $request->validated('slots')
        //  (bungkus dalam DB::transaction)

        // Sementara: tandai onboarding selesai agar mahasiswa tidak tertahan di halaman ini.
        $request->user()->forceFill(['onboarded_at' => now()])->save();

        return redirect()->route('mahasiswa.dashboard')
            ->with('info', 'Penyimpanan data onboarding akan segera tersedia. Kamu bisa melengkapinya nanti di Pengaturan.');
    }

    /** Lewati onboarding: cukup tandai selesai. */
    public function skip(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['onboarded_at' => now()])->save();

        return redirect()->route('mahasiswa.dashboard')
            ->with('info', 'Onboarding dilewati. Kamu bisa menambah mata kuliah kapan saja.');
    }
}
