<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AI\Contracts\AiServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSettingController extends Controller
{
    public function index(): View
    {
        $apiKey = (string) config('ai.api_key');

        return view('admin.ai-settings.index', [
            'driver' => config('ai.driver'),
            'baseUrl' => config('ai.base_url'),
            'timeout' => config('ai.timeout'),
            'retry' => config('ai.retry'),
            'maskedKey' => $apiKey === '' ? null : '••••'.substr($apiKey, -4),
            'endpoints' => config('ai.endpoints', []),
        ]);
    }

    /** Tes koneksi: panggil health() dan tampilkan hasil + latensi. */
    public function testConnection(Request $request, AiServiceInterface $ai): JsonResponse|RedirectResponse
    {
        $health = $ai->health();

        if ($request->wantsJson()) {
            return response()->json($health->toArray());
        }

        return back()
            ->with('health', $health->toArray())
            ->with($health->online ? 'success' : 'error', $health->online
                ? "Layanan AI online ({$health->latencyMs} ms)."
                : 'Layanan AI offline: '.$health->message);
    }
}
