<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$membresia = \App\Models\Membresia::first();

if ($membresia) {
    echo "=== DEBUG MEMBRESÍA ===" . PHP_EOL;
    echo "ID: " . $membresia->id . PHP_EOL;
    echo "Fecha de inicio: " . $membresia->fecha_inicio . PHP_EOL;
    echo "Fecha de fin: " . $membresia->fecha_fin . PHP_EOL;
    echo "Estado en BD: " . $membresia->estado . PHP_EOL;
    echo "Estado actual (calculado): " . $membresia->estado_actual . PHP_EOL;
    echo "Fecha de congelación: " . ($membresia->fecha_congelacion ?? 'null') . PHP_EOL;
    echo "Hoy: " . now()->startOfDay() . PHP_EOL;
    echo "Fecha fin (start of day): " . $membresia->fecha_fin->startOfDay() . PHP_EOL;
    echo "Comparación fecha_fin < hoy: " . ($membresia->fecha_fin->startOfDay()->lt(now()->startOfDay()) ? 'SÍ (vencida)' : 'NO (válida)') . PHP_EOL;

    // Verificar también con el timezone
    echo "=== TIMEZONE INFO ===" . PHP_EOL;
    echo "Timezone config: " . config('app.timezone') . PHP_EOL;
    echo "Timezone actual: " . date_default_timezone_get() . PHP_EOL;
} else {
    echo "No se encontró ninguna membresía" . PHP_EOL;
}
