<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mahasiswa yang belum menyelesaikan onboarding diarahkan ke /onboarding. */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isMahasiswa() && ! $user->isOnboarded()) {
            return redirect()->route('mahasiswa.onboarding.index');
        }

        return $next($request);
    }
}
