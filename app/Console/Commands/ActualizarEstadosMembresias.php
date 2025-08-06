<?php

namespace App\Console\Commands;

use App\Models\Membresia;
use Illuminate\Console\Command;

class ActualizarEstadosMembresias extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'membresias:actualizar-estados';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Actualiza automáticamente los estados de las membresías basado en las fechas';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando actualización de estados de membresías...');

        $membresias = Membresia::with('tipoMembresia')->get();
        $actualizadas = 0;

        foreach ($membresias as $membresia) {
            $estadoAnterior = $membresia->estado;
            $estadoNuevo = $membresia->estado_actual;

            if ($estadoAnterior !== $estadoNuevo) {
                $membresia->update(['estado' => $estadoNuevo]);
                $actualizadas++;

                $this->line("Membresía ID {$membresia->id}: {$estadoAnterior} → {$estadoNuevo}");
            }
        }

        $this->info("Actualización completada. {$actualizadas} membresías actualizadas de {$membresias->count()} total.");

        return Command::SUCCESS;
    }
}
