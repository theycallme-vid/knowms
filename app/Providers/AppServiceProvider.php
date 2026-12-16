<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        date_default_timezone_set('Asia/Jakarta');
        \Carbon\Carbon::setLocale('id');

        // Paksa skema HTTPS hanya ketika request sudah dianggap aman (mematuhi konfigurasi TRUSTED_PROXIES)
        if (request()->isSecure()) {
            URL::forceScheme('https');
        }
    }
}
