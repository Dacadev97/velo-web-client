<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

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
        // Configurar Carbon para fechas en español
        Carbon::setLocale('es');

        // Configurar formato de fechas
        setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'Spanish_Spain', 'Spanish');

        // Forzar HTTPS cuando la app corre detrás de proxy y APP_ENV=production
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}
