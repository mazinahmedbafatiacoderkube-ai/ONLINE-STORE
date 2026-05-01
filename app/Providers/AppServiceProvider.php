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
        View::composer('layouts.navigation', function ($view): void {
            $user = Auth::user();

            if (! $user) {
                $view->with('navNotifications', collect())
                    ->with('navUnreadNotificationCount', 0);

                return;
            }

            $notificationService = app(NotificationService::class);

            $view->with('navNotifications', $notificationService->visibleToUser($user)->take(6)->get())
                ->with('navUnreadNotificationCount', $notificationService->unreadCountForUser($user));
        });
    }
}
