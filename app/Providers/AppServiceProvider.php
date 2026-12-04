<?php

namespace App\Providers;

use App\Models\ActivityLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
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
        Event::listen(Login::class, fn () => ActivityLog::record('login', 'auth', null, 'Login berhasil', label: 'Sistem'));
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user) {
                ActivityLog::create(['user_id' => $event->user->getAuthIdentifier(), 'action' => 'logout', 'module' => 'auth',
                    'subject_label' => 'Sistem', 'description' => 'Logout', 'ip_address' => request()?->ip()]);
            }
        });
    }
}
