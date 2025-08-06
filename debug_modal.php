<?php

require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Contracts\Console\Kernel;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Models\Membresia;

echo "=== DEBUG MODAL CONGELACIÓN ===\n\n";

// Buscar una membresía activa que permita congelación
$membresia = Membresia::with(['usuario', 'tipoMembresia', 'grupoFamiliar', 'convenio'])
    ->whereNull('fecha_congelacion')
    ->whereHas('tipoMembresia', function ($query) {
        $query->where('permite_congelacion', true);
    })
    ->first();

if (!$membresia) {
    echo "❌ No se encontró ninguna membresía activa que permita congelación\n";
    exit(1);
}

echo "📋 Membresía encontrada:\n";
echo "   ID: {$membresia->id}\n";
echo "   Usuario: {$membresia->usuario->nombre}\n";
echo "   Tipo: {$membresia->tipoMembresia->nombre}\n";
echo "   Fecha inicio: {$membresia->fecha_inicio}\n";
echo "   Fecha fin: {$membresia->fecha_fin}\n";
echo "   Fecha congelación: " . ($membresia->fecha_congelacion ?? 'NULL') . "\n\n";

echo "🔍 Validaciones del formulario:\n";

// 1. Verificar fecha_congelacion
$fechaCongelacionCheck = $membresia->fecha_congelacion === null;
echo "   1. fecha_congelacion === null: " . ($fechaCongelacionCheck ? '✅ TRUE' : '❌ FALSE') . "\n";

// 2. Verificar relación tipoMembresia cargada
$tipoMembresiaLoaded = $membresia->relationLoaded('tipoMembresia');
echo "   2. tipoMembresia loaded: " . ($tipoMembresiaLoaded ? '✅ TRUE' : '❌ FALSE') . "\n";

// 3. Verificar tipoMembresia existe
$tipoMembresiaExists = $membresia->tipoMembresia !== null;
echo "   3. tipoMembresia exists: " . ($tipoMembresiaExists ? '✅ TRUE' : '❌ FALSE') . "\n";

// 4. Verificar permite_congelacion
$permiteCongelacion = $membresia->tipoMembresia && $membresia->tipoMembresia->permite_congelacion === true;
echo "   4. permite_congelacion: " . ($permiteCongelacion ? '✅ TRUE' : '❌ FALSE') . "\n";

// 5. Resultado final del visible()
$visible = $fechaCongelacionCheck && $tipoMembresiaExists && $permiteCongelacion;
echo "   5. visible() final: " . ($visible ? '✅ TRUE' : '❌ FALSE') . "\n\n";

echo "🧪 Validaciones del método congelar():\n";

// 6. Verificar estado_actual
$estadoActual = $membresia->estado_actual;
echo "   6. estado_actual: '{$estadoActual}'\n";

$estadoActivoCheck = $estadoActual === 'activa';
echo "   7. estado_actual === 'activa': " . ($estadoActivoCheck ? '✅ TRUE' : '❌ FALSE') . "\n";

// 8. Verificar fecha_congelacion nuevamente (en método congelar)
$noCongeladaCheck = !$membresia->fecha_congelacion;
echo "   8. !fecha_congelacion: " . ($noCongeladaCheck ? '✅ TRUE' : '❌ FALSE') . "\n";

// 9. Resultado final del congelar()
$puedeCongelar = $estadoActivoCheck && $noCongeladaCheck;
echo "   9. puede congelar: " . ($puedeCongelar ? '✅ TRUE' : '❌ FALSE') . "\n\n";

echo "📊 Resumen:\n";
echo "   - Botón visible: " . ($visible ? '✅ SÍ' : '❌ NO') . "\n";
echo "   - Acción ejecutable: " . ($puedeCongelar ? '✅ SÍ' : '❌ NO') . "\n\n";

if ($visible && !$puedeCongelar) {
    echo "⚠️  PROBLEMA DETECTADO: El botón es visible pero la acción no se puede ejecutar\n";
    echo "    Esto puede causar que FilamentPHP desactive el botón después de la validación\n\n";
}

echo "🔬 Detalles técnicos del estado:\n";
$hoy = now()->startOfDay();
$fechaInicio = $membresia->fecha_inicio->startOfDay();
$fechaFin = $membresia->fecha_fin->startOfDay();

echo "   - Hoy: {$hoy}\n";
echo "   - Fecha inicio: {$fechaInicio}\n";
echo "   - Fecha fin: {$fechaFin}\n";
echo "   - Días restantes: {$membresia->dias_restantes}\n";
echo "   - Fecha fin < hoy: " . ($fechaFin->lt($hoy) ? '✅ TRUE' : '❌ FALSE') . "\n";
echo "   - Fecha inicio > hoy: " . ($fechaInicio->gt($hoy) ? '✅ TRUE' : '❌ FALSE') . "\n";

echo "\n=== FIN DEBUG ===\n";
