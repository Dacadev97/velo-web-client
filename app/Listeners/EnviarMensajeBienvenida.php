<?php

namespace App\Listeners;

use App\Events\UsuarioCreado;
use App\Services\WhatsAppService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class EnviarMensajeBienvenida implements ShouldQueue
{
    use InteractsWithQueue;

    private WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    public function handle(UsuarioCreado $event): void
    {
        if ($this->whatsAppService->isConfigured()) {
            $this->whatsAppService->sendBienvenida($event->usuario);
        }
    }
}
