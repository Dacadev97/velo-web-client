<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$membresia = \App\Models\Membresia::first();
$membresia->update(['fecha_congelacion' => now()]);

echo "Membresía congelada para probar la reactivación automática." . PHP_EOL;
echo "Estado actual: " . $membresia->fresh()->estado_actual . PHP_EOL;
