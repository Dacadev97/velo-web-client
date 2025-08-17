<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\ValoracionFisica;

class InicializarValoraciones extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'valoraciones:inicializar';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crear valoraciones físicas iniciales para usuarios existentes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $usuarios = User::whereDoesntHave('valoracionesFisicas')->get();

        $this->info("Encontrados {$usuarios->count()} usuarios sin valoraciones físicas");

        if ($usuarios->count() === 0) {
            $this->info('Todos los usuarios ya tienen valoraciones físicas.');
            return;
        }

        $this->withProgressBar($usuarios, function ($usuario) {
            $edad = $usuario->fecha_nacimiento ? \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age : null;

            ValoracionFisica::create([
                'user_id' => $usuario->id,
                'fecha' => now(),
                'cc' => $usuario->documento ?? null,
                'edad' => $edad,
                'telefono' => $usuario->telefono ?? null,
                'direccion' => $usuario->direccion ?? null,
                'tipo_sangre' => $usuario->tipo_sangre ?? null,
                'contacto_emergencia' => $usuario->contacto_emergencia ?? null,
                'telefono_emergencia' => $usuario->telefono_emergencia ?? null,
                'peso' => 0,
                'altura' => 0,
                'imc' => 0,
                'porcentaje_grasa' => 0,
                'masa_muscular' => 0,
                'observaciones' => 'Valoración inicial creada automáticamente'
            ]);
        });

        $this->newLine();
        $this->info("✅ Se crearon {$usuarios->count()} valoraciones físicas exitosamente.");
    }
}
