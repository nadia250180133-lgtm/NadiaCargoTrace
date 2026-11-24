<?php

namespace App\Providers;

use App\Models\Notification;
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
        // Bagikan data notifikasi unread ke layout secara global
        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                $userId = Auth::id();
                $unreadNotifications = Notification::where('user_id', $userId)->latest()->take(6)->get();
                $unreadCount = Notification::where('user_id', $userId)->where('is_read', false)->count();

                $view->with([
                    'unreadNotifications' => $unreadNotifications,
                    'unreadCount' => $unreadCount,
                ]);
            } else {
                $view->with([
                    'unreadNotifications' => collect(),
                    'unreadCount' => 0,
                ]);
            }
        });
    }
}

