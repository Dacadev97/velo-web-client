<?php

namespace App\Filament\User\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class MiMembresia extends BaseWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();
        $membresiaActiva = $user->membresia_activa;
        
        if (!$membresiaActiva) {
            return [
                Stat::make('Estado de Membresía', 'Sin membresía activa')
                    ->description('Contacta administración para activar tu membresía')
                    ->descriptionIcon('heroicon-m-exclamation-triangle')
                    ->color('danger'),
            ];
        }
        
        $diasRestantes = $membresiaActiva->dias_restantes;
        $ingresoHoy = $user->ingreso_hoy;
        
        return [
            Stat::make('Membresía Activa', $membresiaActiva->tipoMembresia->nombre)
                ->description('Válida hasta ' . $membresiaActiva->fecha_fin->format('d/m/Y'))
                ->descriptionIcon('heroicon-m-identification')
                ->color('success'),
                
            Stat::make('Días Restantes', $diasRestantes >= 0 ? $diasRestantes : 'Vencida')
                ->description($diasRestantes < 0 ? 'Membresía vencida' : 'días de vigencia')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color($diasRestantes <= 7 ? 'warning' : 'success'),
                
            Stat::make('Ingreso de Hoy', $ingresoHoy ? 'Registrado' : 'Pendiente')
                ->description($ingresoHoy ? 'a las ' . $ingresoHoy->hora->format('H:i') : 'No has registrado tu ingreso')
                ->descriptionIcon('heroicon-m-arrow-right-on-rectangle')
                ->color($ingresoHoy ? 'success' : 'warning'),
        ];
    }
}
