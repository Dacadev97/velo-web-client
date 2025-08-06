<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Configuracion;

class ConfiguracionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configuraciones = Configuracion::configuracionesPorDefecto();
        
        foreach ($configuraciones as $clave => $config) {
            Configuracion::establecer(
                $clave,
                $config['valor'],
                $config['descripcion'],
                $config['tipo']
            );
        }
    }
}
