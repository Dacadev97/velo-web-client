<?php

namespace App\Listeners;

use App\Events\MembresiaActivada;
use App\Services\WhatsAppService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class EnviarNotificacionMembresiaActivada implements ShouldQueue
{
    use InteractsWithQueue;

    private WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    public function handle(MembresiaActivada $event): void
    {
        if ($this->whatsAppService->isConfigured()) {
            $this->whatsAppService->sendMembresiaActivada($event->usuario, $event->membresia);
        }
    }
}
