<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ReporteValoracionesController extends Controller
{
    public function show($user)
    {
        $user = User::findOrFail($user);

        $valoraciones = $user->valoracionesFisicas()->orderBy('fecha')->get();

        $data = [
            'fechas' => $valoraciones->pluck('fecha')->map(fn($fecha) => $fecha->format('d/m/Y'))->toArray(),
            'pesos' => $valoraciones->pluck('peso')->toArray(),
            'tallas' => $valoraciones->pluck('talla')->toArray(),
            'imcs' => $valoraciones->pluck('imc')->toArray(),
            'porcentajes_grasa' => $valoraciones->pluck('porcentaje_grasa')->toArray(),
            'porcentajes_musculo' => $valoraciones->pluck('porcentaje_musculo')->toArray(),
            'iccs' => $valoraciones->pluck('icc')->toArray(),
            'abdomen' => $valoraciones->pluck('abdomen')->toArray(),
            'cintura' => $valoraciones->pluck('cintura')->toArray(),
            'cadera' => $valoraciones->pluck('cadera')->toArray(),
        ];

        $estadisticas = [
            'total_valoraciones' => $valoraciones->count(),
            'peso_promedio' => $valoraciones->avg('peso'),
            'talla_promedio' => $valoraciones->avg('talla'),
            'imc_promedio' => $valoraciones->avg('imc'),
            'porcentaje_grasa_promedio' => $valoraciones->avg('porcentaje_grasa'),
            'porcentaje_musculo_promedio' => $valoraciones->avg('porcentaje_musculo'),
            'icc_promedio' => $valoraciones->avg('icc'),
            'primera_valoracion' => $valoraciones->min('fecha'),
            'ultima_valoracion' => $valoraciones->max('fecha'),
        ];

        return view('reporte-valoraciones', compact('user', 'data', 'estadisticas'));
    }

    public function pdf($user)
    {
        $user = User::findOrFail($user);

        $valoraciones = $user->valoracionesFisicas()->orderBy('fecha')->get();

        $data = [
            'fechas' => $valoraciones->pluck('fecha')->map(fn($fecha) => $fecha->format('d/m/Y'))->toArray(),
            'pesos' => $valoraciones->pluck('peso')->toArray(),
            'tallas' => $valoraciones->pluck('talla')->toArray(),
            'imcs' => $valoraciones->pluck('imc')->toArray(),
            'porcentajes_grasa' => $valoraciones->pluck('porcentaje_grasa')->toArray(),
            'porcentajes_musculo' => $valoraciones->pluck('porcentaje_musculo')->toArray(),
            'iccs' => $valoraciones->pluck('icc')->toArray(),
            'abdomen' => $valoraciones->pluck('abdomen')->toArray(),
            'cintura' => $valoraciones->pluck('cintura')->toArray(),
            'cadera' => $valoraciones->pluck('cadera')->toArray(),
        ];

        $estadisticas = [
            'total_valoraciones' => $valoraciones->count(),
            'peso_promedio' => $valoraciones->avg('peso'),
            'talla_promedio' => $valoraciones->avg('talla'),
            'imc_promedio' => $valoraciones->avg('imc'),
            'porcentaje_grasa_promedio' => $valoraciones->avg('porcentaje_grasa'),
            'porcentaje_musculo_promedio' => $valoraciones->avg('porcentaje_musculo'),
            'icc_promedio' => $valoraciones->avg('icc'),
            'primera_valoracion' => $valoraciones->min('fecha'),
            'ultima_valoracion' => $valoraciones->max('fecha'),
        ];

        $pdf = Pdf::loadView('reporte-valoraciones-pdf', compact('user', 'data', 'estadisticas'));

        $filename = 'reporte_valoraciones_' . $user->nombre . '_' . now()->format('Y-m-d_H-i-s') . '.pdf';

        return $pdf->download($filename);
    }
}
