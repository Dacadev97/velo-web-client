<?php

namespace App\Listeners;

use App\Events\MembresiaCongelada;
use App\Services\WhatsAppService;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class EnviarNotificacionMembresiaCongelada implements ShouldQueue
{
    use InteractsWithQueue;

    private WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    public function handle(MembresiaCongelada $event): void
    {
        if ($this->whatsAppService->isConfigured()) {
            $this->whatsAppService->sendMembresiaCongelada($event->usuario, $event->membresia);
        }
    }
}
