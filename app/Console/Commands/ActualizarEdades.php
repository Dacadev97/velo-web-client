<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ValoracionFisica;
use Carbon\Carbon;

class ActualizarEdades extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'valoraciones:actualizar-edades';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Actualizar las edades en las valoraciones físicas existentes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $valoraciones = ValoracionFisica::with('usuario')->get();
        $actualizadas = 0;

        $this->info("Actualizando edades en {$valoraciones->count()} valoraciones...");

        $this->withProgressBar($valoraciones, function ($valoracion) use (&$actualizadas) {
            if ($valoracion->usuario && $valoracion->usuario->fecha_nacimiento) {
                $edad = Carbon::parse($valoracion->usuario->fecha_nacimiento)->age;
                $valoracion->update(['edad' => $edad]);
                $actualizadas++;
            }
        });

        $this->newLine();
        $this->info("✅ Se actualizaron las edades de {$actualizadas} valoraciones exitosamente.");
    }
}
