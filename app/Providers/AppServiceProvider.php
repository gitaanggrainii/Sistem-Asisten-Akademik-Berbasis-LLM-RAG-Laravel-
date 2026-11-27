<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Nama hari/bulan dalam bahasa Indonesia (translatedFormat, diffForHumans).
        Carbon::setLocale(config('app.locale'));

        // Data lonceng notifikasi di topbar mahasiswa.
        View::composer('layouts.partials.notification-bell', function ($view) {
            $user = auth()->user();

            $view->with([
                'unreadNotificationCount' => $user ? $user->unreadNotifications()->count() : 0,
                'latestNotifications' => $user ? $user->notifications()->latest()->limit(5)->get() : collect(),
            ]);
        });
    }
}
