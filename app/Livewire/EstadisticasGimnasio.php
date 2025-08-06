<?php

namespace App\Livewire;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\User;
use App\Models\Membresia;
use App\Models\Ingreso;
use App\Models\Configuracion;

class EstadisticasGimnasio extends BaseWidget
{
    protected function getStats(): array
    {
        $usuariosTotal = User::where('is_admin', false)->count();
        $membresiaActivas = Membresia::activas()->count();
        $ingresosHoy = Ingreso::hoy()->count();
        $aforoMaximo = Configuracion::obtener('aforo_maximo', 50);
        $membresiasPorVencer = Membresia::proximasAVencer(7)->count();
        
        return [
            Stat::make('Usuarios Registrados', $usuariosTotal)
                ->description('Total de usuarios en el sistema')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
                
            Stat::make('Membresías Activas', $membresiaActivas)
                ->description('Membresías vigentes')
                ->descriptionIcon('heroicon-m-identification')
                ->color('success'),
                
            Stat::make('Aforo Actual', $ingresosHoy . ' / ' . $aforoMaximo)
                ->description('Personas en el gimnasio hoy')
                ->descriptionIcon('heroicon-m-arrow-right-on-rectangle')
                ->color($ingresosHoy >= $aforoMaximo * 0.8 ? 'warning' : 'info'),
                
            Stat::make('Próximas a Vencer', $membresiasPorVencer)
                ->description('Membresías que vencen en 7 días')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($membresiasPorVencer > 0 ? 'warning' : 'success'),
        ];
    }
}
