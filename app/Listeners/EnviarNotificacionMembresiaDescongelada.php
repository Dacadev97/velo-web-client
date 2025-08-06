<?php

namespace App\Listeners;

use App\Events\MembresiaDescongelada;
use App\Services\WhatsAppService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class EnviarNotificacionMembresiaDescongelada implements ShouldQueue
{
    use InteractsWithQueue;

    private WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    public function handle(MembresiaDescongelada $event): void
    {
        if ($this->whatsAppService->isConfigured()) {
            $this->whatsAppService->sendMembresiaDescongelada($event->usuario, $event->membresia);
        }
    }
}
