<?php

require_once 'vendor/autoload.php';

// Configurar la aplicación Laravel
$app = require_once 'bootstrap/app.php';
$app->boot();

echo "=== DATOS CREADOS POR LOS SEEDERS ===\n\n";

echo "📋 USUARIOS CREADOS:\n";
echo "===================\n";
$users = App\Models\User::all();
foreach ($users as $user) {
    echo "• {$user->nombre} ({$user->documento}) - Admin: " . ($user->is_admin ? 'Sí' : 'No') . "\n";
}

echo "\n💳 MEMBRESÍAS CREADAS:\n";
echo "====================\n";
$membresias = App\Models\Membresia::with(['usuario', 'tipoMembresia'])->get();
foreach ($membresias as $membresia) {
    echo "• {$membresia->usuario->nombre} - {$membresia->tipoMembresia->nombre} - Estado: {$membresia->estado}\n";
    echo "  Vigencia: {$membresia->fecha_inicio->format('Y-m-d')} a {$membresia->fecha_fin->format('Y-m-d')}\n";
}

echo "\n🏋️ TIPOS DE MEMBRESÍA:\n";
echo "=====================\n";
$tipos = App\Models\TipoMembresia::all();
foreach ($tipos as $tipo) {
    echo "• {$tipo->nombre} - \${$tipo->precio} - {$tipo->duracion_dias} días\n";
}

echo "\n✅ ¡Datos cargados exitosamente!\n";
