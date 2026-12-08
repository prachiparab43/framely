<?php

namespace App\Providers;

use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            $unreadCount = ($user && $user->hasVerifiedEmail())
                ? app(NotificationService::class)->unreadCountFor($user)
                : 0;

            $view->with('unreadNotificationsCount', $unreadCount);
        });
    }
}
