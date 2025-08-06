<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcesarNotificacionWhatsApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 120;
    public $tries = 3;

    private string $telefono;
    private string $mensaje;
    private string $tipo;

    public function __construct(string $telefono, string $mensaje, string $tipo = 'general')
    {
        $this->telefono = $telefono;
        $this->mensaje = $mensaje;
        $this->tipo = $tipo;
    }

    public function handle(WhatsAppService $whatsAppService): void
    {
        try {
            $enviado = $whatsAppService->sendMessage($this->telefono, $this->mensaje);

            if (!$enviado) {
                Log::warning("No se pudo enviar mensaje WhatsApp", [
                    'telefono' => $this->telefono,
                    'tipo' => $this->tipo
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error en job de WhatsApp: " . $e->getMessage(), [
                'telefono' => $this->telefono,
                'tipo' => $this->tipo,
                'intento' => $this->attempts()
            ]);

            // Si falló después del último intento, no reintentes más
            if ($this->attempts() >= $this->tries) {
                return;
            }

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Job WhatsApp falló definitivamente", [
            'telefono' => $this->telefono,
            'tipo' => $this->tipo,
            'error' => $exception->getMessage()
        ]);
    }
}
