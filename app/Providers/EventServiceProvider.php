<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // Eventos de membresías para WhatsApp
        \App\Events\MembresiaActivada::class => [
            \App\Listeners\EnviarNotificacionMembresiaActivada::class,
        ],

        \App\Events\MembresiaCongelada::class => [
            \App\Listeners\EnviarNotificacionMembresiaCongelada::class,
        ],

        \App\Events\MembresiaDescongelada::class => [
            \App\Listeners\EnviarNotificacionMembresiaDescongelada::class,
        ],

        \App\Events\UsuarioCreado::class => [
            \App\Listeners\EnviarMensajeBienvenida::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
