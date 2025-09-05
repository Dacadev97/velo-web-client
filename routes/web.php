<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect('/admin/login');
});

// Ruta para el reporte de valoraciones físicas
Route::get('/admin/users/{user}/reporte-valoraciones', [\App\Http\Controllers\ReporteValoracionesController::class, 'show'])
    ->name('filament.admin.resources.users.reporte-valoraciones')
    ->middleware(['auth']);

// Ruta para exportar el reporte a PDF
Route::get('/admin/users/{user}/reporte-valoraciones-pdf', [\App\Http\Controllers\ReporteValoracionesController::class, 'pdf'])
    ->name('filament.admin.resources.users.reporte-valoraciones-pdf')
    ->middleware(['auth']);

// Política de Privacidad para WhatsApp Business

Route::get('/politica-privacidad', function () {
    return view('politica-privacidad');
})->name('politica.privacidad');

// Ruta para el kiosko de registro
Route::get('/kiosko', function () {
    return view('kiosko');
})->name('kiosko');

// Rutas para acciones de membresía
Route::middleware(['web'])->group(function () {
    Route::get('/membresia/{membresia}/congelar', function (\App\Models\Membresia $membresia) {
        // Verificar que puede ser congelada
        if (
            $membresia->fecha_congelacion === null &&
            $membresia->estado_actual === 'activa' &&
            $membresia->tipoMembresia->permite_congelacion
        ) {

            $membresia->update([
                'fecha_congelacion' => now(),
                'motivo_congelacion' => 'Congelación manual desde panel administrativo',
            ]);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "La membresía de {$membresia->usuario->nombre} ha sido congelada exitosamente."
                ]);
            }

            session()->flash('success', "La membresía de {$membresia->usuario->nombre} ha sido congelada exitosamente.");
        } else {
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede congelar esta membresía.'
                ]);
            }

            session()->flash('error', 'No se puede congelar esta membresía.');
        }

        return redirect()->route('filament.admin.resources.membresias.index');
    })->name('membresia.congelar');

    Route::get('/membresia/{membresia}/descongelar', function (\App\Models\Membresia $membresia) {
        // Verificar que puede ser descongelada
        if ($membresia->fecha_congelacion !== null) {
            $diasCongelada = $membresia->dias_congelados_actuales;
            $membresia->descongelar();

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "La membresía de {$membresia->usuario->nombre} ha sido descongelada. Se extendió {$diasCongelada} días."
                ]);
            }

            session()->flash('success', "La membresía de {$membresia->usuario->nombre} ha sido descongelada. Se extendió {$diasCongelada} días.");
        } else {
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta membresía no está congelada.'
                ]);
            }

            session()->flash('error', 'Esta membresía no está congelada.');
        }

        return redirect()->route('filament.admin.resources.membresias.index');
    })->name('membresia.descongelar');
});
