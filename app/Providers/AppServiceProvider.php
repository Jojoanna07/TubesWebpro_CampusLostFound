<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;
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
        // Berlaku untuk login lewat form maupun otomatis lewat "Ingat saya".
        Event::listen(fn (Login $event) => DB::table('users')
            ->where('id', $event->user->getAuthIdentifier())->update(['terakhir_login_at' => now()]));
    }
}
