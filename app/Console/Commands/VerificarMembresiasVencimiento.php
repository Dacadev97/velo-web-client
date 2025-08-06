<?php

namespace App\Console\Commands;

use App\Models\Membresia;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class VerificarMembresiasVencimiento extends Command
{
    protected $signature = 'membresias:verificar-vencimiento';
    protected $description = 'Verifica membresías próximas a vencer y vencidas para enviar notificaciones WhatsApp';

    private WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        parent::__construct();
        $this->whatsAppService = $whatsAppService;
    }

    public function handle(): int
    {
        $this->info('Verificando membresías próximas a vencer y vencidas...');

        if (!$this->whatsAppService->isConfigured()) {
            $this->warn('WhatsApp no está configurado. Saltando notificaciones.');
            return self::SUCCESS;
        }

        // Verificar membresías que vencen en 3 días
        $this->verificarProximasVencer();

        // Verificar membresías vencidas ayer
        $this->verificarVencidas();

        $this->info('Verificación completada.');
        return self::SUCCESS;
    }

    private function verificarProximasVencer(): void
    {
        $fechaLimite = Carbon::now()->addDays(3)->format('Y-m-d');

        $membresias = Membresia::with(['user', 'tipoMembresia'])
            ->where('estado', 'activa')
            ->whereDate('fecha_fin', $fechaLimite)
            ->whereHas('user', function ($query) {
                $query->whereNotNull('telefono');
            })
            ->get();

        $count = 0;
        foreach ($membresias as $membresia) {
            try {
                if ($this->whatsAppService->sendMembresiaProximaVencer($membresia->user, $membresia)) {
                    $count++;
                    Log::info("Notificación de vencimiento enviada", [
                        'usuario' => $membresia->user->nombre,
                        'membresia_id' => $membresia->id
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Error enviando notificación de vencimiento", [
                    'usuario' => $membresia->user->nombre,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("Enviadas {$count} notificaciones de membresías próximas a vencer.");
    }

    private function verificarVencidas(): void
    {
        $fechaAyer = Carbon::yesterday()->format('Y-m-d');

        $membresias = Membresia::with(['user', 'tipoMembresia'])
            ->where('estado', 'vencida')
            ->whereDate('fecha_fin', $fechaAyer)
            ->whereHas('user', function ($query) {
                $query->whereNotNull('telefono');
            })
            ->get();

        $count = 0;
        foreach ($membresias as $membresia) {
            try {
                if ($this->whatsAppService->sendMembresiaVencida($membresia->user, $membresia)) {
                    $count++;
                    Log::info("Notificación de vencimiento enviada", [
                        'usuario' => $membresia->user->nombre,
                        'membresia_id' => $membresia->id
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Error enviando notificación de vencida", [
                    'usuario' => $membresia->user->nombre,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("Enviadas {$count} notificaciones de membresías vencidas.");
    }
}
