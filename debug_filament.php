<?php

require_once __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Contracts\Console\Kernel;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Models\Membresia;
use Filament\Tables\Actions\Action;

echo "=== DEBUG FILAMENT ACTION ===\n\n";

// Simular la creación de la acción como en el Resource
$action = Action::make('congelar')
    ->label('Congelar')
    ->icon('heroicon-o-pause-circle')
    ->color('warning')
    ->requiresConfirmation()
    ->modalHeading('Congelar Membresía')
    ->modalDescription('¿Estás seguro de que deseas congelar esta membresía?')
    ->modalSubmitActionLabel('Sí, Congelar')
    ->modalCancelActionLabel('Cancelar')
    ->modalIcon('heroicon-o-exclamation-triangle')
    ->modalIconColor('warning');

echo "✅ Acción creada exitosamente\n";

// Buscar una membresía de prueba
$membresia = Membresia::with(['usuario', 'tipoMembresia'])
    ->whereNull('fecha_congelacion')
    ->whereHas('tipoMembresia', function ($query) {
        $query->where('permite_congelacion', true);
    })
    ->first();

if (!$membresia) {
    echo "❌ No se encontró ninguna membresía de prueba\n";
    exit(1);
}

echo "📋 Membresía de prueba: ID {$membresia->id}\n";

// Verificar las propiedades de la acción
echo "\n🔍 Propiedades de la acción:\n";

try {
    $reflection = new ReflectionClass($action);
    echo "   - Clase: " . $reflection->getName() . "\n";

    // Verificar si tiene métodos específicos
    $methods = ['isVisible', 'isEnabled', 'isDisabled', 'canRun'];
    foreach ($methods as $method) {
        if ($reflection->hasMethod($method)) {
            echo "   - Método {$method}: ✅ EXISTS\n";
        } else {
            echo "   - Método {$method}: ❌ NOT EXISTS\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error en reflection: " . $e->getMessage() . "\n";
}

// Verificar configuración específica de FilamentPHP
echo "\n⚙️  Configuración FilamentPHP:\n";

// Comprobar si está usando la versión correcta
$filamentVersion = \Composer\InstalledVersions::getVersion('filament/filament') ?? 'unknown';
echo "   - Versión Filament: {$filamentVersion}\n";

// Verificar dependencias relacionadas
$livewireVersion = \Composer\InstalledVersions::getVersion('livewire/livewire') ?? 'unknown';
echo "   - Versión Livewire: {$livewireVersion}\n";

$alpineVersion = \Composer\InstalledVersions::getVersion('alpinejs/alpine') ?? 'unknown';
echo "   - Versión Alpine: {$alpineVersion}\n";

echo "\n🧪 Test de validación simple:\n";

// Test básico del método congelar
try {
    echo "   - Test estado_actual: '{$membresia->estado_actual}'\n";
    echo "   - Test fecha_congelacion: " . ($membresia->fecha_congelacion ?? 'NULL') . "\n";
    echo "   - Test permite_congelacion: " . ($membresia->tipoMembresia->permite_congelacion ? 'TRUE' : 'FALSE') . "\n";

    // Simular la condición visible
    $visible = $membresia->fecha_congelacion === null &&
        $membresia->tipoMembresia &&
        $membresia->tipoMembresia->permite_congelacion === true;

    echo "   - Condición visible: " . ($visible ? '✅ TRUE' : '❌ FALSE') . "\n";
} catch (Exception $e) {
    echo "❌ Error en test: " . $e->getMessage() . "\n";
}

echo "\n💡 Recomendaciones:\n";
echo "   1. Verificar que las relaciones estén bien configuradas\n";
echo "   2. Comprobar que no hay middleware o policies bloqueando\n";
echo "   3. Revisar logs de Laravel para errores JavaScript\n";
echo "   4. Verificar que Alpine.js esté cargado correctamente\n";

echo "\n=== FIN DEBUG ===\n";
