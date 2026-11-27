<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModelVersion;
use App\Models\ChatSession;
use App\Models\Document;
use App\Models\TrainingJob;
use App\Models\User;
use App\Services\AI\Contracts\AiServiceInterface;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AiServiceInterface $ai): View
    {
        $stats = [
            'students' => User::mahasiswa()->count(),
            'active_students' => User::mahasiswa()->where('is_active', true)->count(),
            'documents' => Document::count(),
            'chat_sessions' => ChatSession::count(),
        ];

        // health() tidak melempar exception: layanan mati dikembalikan sebagai offline.
        $health = $ai->health();

        $recentJobs = TrainingJob::with(['triggeredBy', 'aiModelVersion'])->latest()->limit(5)->get();

        // Jumlah dokumen diunggah per minggu (8 minggu terakhir), dihitung di PHP agar tidak bergantung dialek SQL.
        $firstWeek = now()->startOfWeek(Carbon::MONDAY)->subWeeks(7);
        $uploads = Document::where('created_at', '>=', $firstWeek)->pluck('created_at')
            ->countBy(fn ($date) => Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString());

        $chart = collect(range(0, 7))->map(function ($i) use ($firstWeek, $uploads) {
            $week = $firstWeek->copy()->addWeeks($i);

            return [
                'label' => $week->translatedFormat('d M'),
                'total' => $uploads[$week->toDateString()] ?? 0,
            ];
        });

        return view('admin.dashboard.index', [
            'stats' => $stats,
            'health' => $health,
            'activeModel' => AiModelVersion::active()->first(),
            'recentJobs' => $recentJobs,
            'chart' => $chart,
        ]);
    }
}
