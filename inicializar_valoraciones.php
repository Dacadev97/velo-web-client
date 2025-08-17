<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';

use App\Models\User;
use App\Models\ValoracionFisica;

$usuarios = User::whereDoesntHave('valoracionesFisicas')->get();

echo "Encontrados {$usuarios->count()} usuarios sin valoraciones físicas\n";

foreach ($usuarios as $usuario) {
    ValoracionFisica::create([
        'user_id' => $usuario->id,
        'fecha_valoracion' => now(),
        'peso' => 0,
        'altura' => 0,
        'imc' => 0,
        'porcentaje_grasa' => 0,
        'masa_muscular' => 0,
        'observaciones' => 'Valoración inicial creada automáticamente'
    ]);
    echo "Valoración creada para: {$usuario->nombre}\n";
}

echo "Proceso completado.\n";
