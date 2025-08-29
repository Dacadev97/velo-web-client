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

        // Nuevos cálculos
        $ingresosEstaSemana = $this->getIngresosEstaSemana();
        $ingresosSemanaAnterior = $this->getIngresosSemanaAnterior();
        $membresasNuevasEsteMes = $this->getMembresasNuevasEsteMes();
        $membresiasInactivas = $this->getMembresiasInactivas();

        // Stats más poderosos
        $revenueEsteMes = $this->getRevenueEsteMes();
        $revenueMesAnterior = $this->getRevenueMesAnterior();
        $horaPico = $this->getHoraPico();
        $concentracionHoraPico = $this->getConcentracionHoraPico();
        $tasaRetencion = $this->getTasaRetencion();

        return [
            // 🎯 CRÍTICOS PARA EL NEGOCIO
            Stat::make('Recaudo Este Mes', '$' . number_format($revenueEsteMes, 0, ',', '.'))
                ->description($this->getRevenueTendencia($revenueEsteMes, $revenueMesAnterior))
                ->descriptionIcon($this->getRevenueIcon($revenueEsteMes, $revenueMesAnterior))
                ->color($this->getRevenueColor($revenueEsteMes, $revenueMesAnterior)),

            Stat::make('Retención', $tasaRetencion . '%')
                ->description($this->getRetencionDescription($tasaRetencion))
                ->descriptionIcon('heroicon-m-heart')
                ->color($this->getRetencionColor($tasaRetencion)),

            Stat::make('Membresías Activas', $membresiaActivas)
                ->description('Membresías vigentes')
                ->descriptionIcon('heroicon-m-identification')
                ->color('success'),

            // ⚠️ REQUIEREN ACCIÓN INMEDIATA
            Stat::make('Próximas a Vencer', $membresiasPorVencer)
                ->description('Membresías que vencen en 7 días')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($membresiasPorVencer > 0 ? 'warning' : 'success'),

            Stat::make('Membresías Inactivas', $membresiasInactivas)
                ->description('Sin ingresos en 7+ días')
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color($this->getInactivasColor($membresiasInactivas, $membresiaActivas)),

            // 📊 MONITOREO OPERACIONAL
            Stat::make('Aforo Actual', $ingresosHoy . ' / ' . $membresiaActivas)
                ->description('Ingresos hoy vs membresías activas')
                ->descriptionIcon('heroicon-m-arrow-right-on-rectangle')
                ->color($this->getAforoColor($ingresosHoy, $membresiaActivas, $aforoMaximo)),

            Stat::make('Ingresos Esta Semana', $ingresosEstaSemana)
                ->description($this->getTendenciaSemanal($ingresosEstaSemana, $ingresosSemanaAnterior))
                ->descriptionIcon($this->getTendenciaIcon($ingresosEstaSemana, $ingresosSemanaAnterior))
                ->color($this->getTendenciaColor($ingresosEstaSemana, $ingresosSemanaAnterior)),

            Stat::make('Ingresos Ocasionales', $this->getIngresosOcasionalesEsteMes())
                ->description('Pago por día este mes')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('warning'),

            // 📈 CRECIMIENTO Y ANÁLISIS
            Stat::make('Nuevas Este Mes', $membresasNuevasEsteMes)
                ->description('Membresías nuevas en ' . now()->format('M Y'))
                ->descriptionIcon('heroicon-m-plus-circle')
                ->color($membresasNuevasEsteMes > 0 ? 'success' : 'gray'),

            Stat::make('Hora Pico', $horaPico)
                ->description("Concentración: {$concentracionHoraPico}%")
                ->descriptionIcon('heroicon-m-clock')
                ->color($this->getConcentracionColor($concentracionHoraPico)),

            // 📋 INFORMACIÓN GENERAL
            Stat::make('Usuarios Registrados', $usuariosTotal)
                ->description('Total de usuarios en el sistema')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
        ];
    }

    /**
     * Calcula el color del indicador de aforo basado en múltiples factores
     */
    private function getAforoColor(int $ingresosHoy, int $membresiaActivas, int $aforoMaximo): string
    {
        // Si no hay membresías activas, mostrar neutral
        if ($membresiaActivas === 0) {
            return 'gray';
        }

        // Calcular porcentaje de ocupación vs membresías activas
        $porcentajeVsMembresías = ($ingresosHoy / $membresiaActivas) * 100;

        // Calcular porcentaje vs aforo máximo
        $porcentajeVsAforo = ($ingresosHoy / $aforoMaximo) * 100;

        // Lógica de colores basada en ambos factores
        if ($porcentajeVsAforo >= 90) {
            return 'danger';  // Rojo: Cerca del límite físico
        } elseif ($porcentajeVsAforo >= 80) {
            return 'warning'; // Amarillo: Alto aforo
        } elseif ($porcentajeVsMembresías >= 60) {
            return 'success'; // Verde: Buena participación
        } elseif ($porcentajeVsMembresías >= 30) {
            return 'info';    // Azul: Participación moderada
        } else {
            return 'gray';    // Gris: Baja participación
        }
    }

    /**
     * Obtiene los ingresos de esta semana (lunes a domingo)
     */
    private function getIngresosEstaSemana(): int
    {
        $inicioSemana = now()->startOfWeek();
        $finSemana = now()->endOfWeek();

        return Ingreso::whereBetween('fecha', [$inicioSemana, $finSemana])->count();
    }

    /**
     * Obtiene los ingresos de la semana anterior
     */
    private function getIngresosSemanaAnterior(): int
    {
        $inicioSemanaAnterior = now()->subWeek()->startOfWeek();
        $finSemanaAnterior = now()->subWeek()->endOfWeek();

        return Ingreso::whereBetween('fecha', [$inicioSemanaAnterior, $finSemanaAnterior])->count();
    }

    /**
     * Obtiene las membresías nuevas de este mes
     */
    private function getMembresasNuevasEsteMes(): int
    {
        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();

        return Membresia::whereBetween('created_at', [$inicioMes, $finMes])->count();
    }

    /**
     * Obtiene las membresías activas sin ingresos en los últimos 7 días
     */
    private function getMembresiasInactivas(): int
    {
        $hace7Dias = now()->subDays(7);

        // Obtener IDs de usuarios con membresías activas
        $usuariosConMembresiasActivas = Membresia::activas()->pluck('user_id');

        // Obtener IDs de usuarios que han ingresado en los últimos 7 días
        $usuariosConIngresosRecientes = Ingreso::where('fecha', '>=', $hace7Dias)
            ->pluck('user_id')
            ->unique();

        // Contar usuarios con membresía activa pero sin ingresos recientes
        return $usuariosConMembresiasActivas->diff($usuariosConIngresosRecientes)->count();
    }

    /**
     * Genera la descripción de tendencia semanal
     */
    private function getTendenciaSemanal(int $actual, int $anterior): string
    {
        if ($anterior === 0) {
            return $actual > 0 ? 'Primera semana con datos' : 'Sin ingresos esta semana';
        }

        $diferencia = $actual - $anterior;
        $porcentaje = round(($diferencia / $anterior) * 100);

        if ($diferencia > 0) {
            return "+{$diferencia} vs semana anterior (+{$porcentaje}%)";
        } elseif ($diferencia < 0) {
            return "{$diferencia} vs semana anterior ({$porcentaje}%)";
        } else {
            return "Igual que semana anterior";
        }
    }

    /**
     * Obtiene el icono de tendencia
     */
    private function getTendenciaIcon(int $actual, int $anterior): string
    {
        if ($anterior === 0) {
            return 'heroicon-m-calendar-days';
        }

        $diferencia = $actual - $anterior;

        if ($diferencia > 0) {
            return 'heroicon-m-arrow-trending-up';
        } elseif ($diferencia < 0) {
            return 'heroicon-m-arrow-trending-down';
        } else {
            return 'heroicon-m-minus';
        }
    }

    /**
     * Obtiene el color de tendencia
     */
    private function getTendenciaColor(int $actual, int $anterior): string
    {
        if ($anterior === 0) {
            return 'info';
        }

        $diferencia = $actual - $anterior;

        if ($diferencia > 0) {
            return 'success';
        } elseif ($diferencia < 0) {
            return 'danger';
        } else {
            return 'warning';
        }
    }

    /**
     * Obtiene el color para membresías inactivas
     */
    private function getInactivasColor(int $inactivas, int $totalActivas): string
    {
        if ($totalActivas === 0) {
            return 'gray';
        }

        $porcentaje = ($inactivas / $totalActivas) * 100;

        if ($porcentaje >= 50) {
            return 'danger';   // Rojo: Más del 50% inactivo
        } elseif ($porcentaje >= 30) {
            return 'warning';  // Amarillo: 30-49% inactivo
        } elseif ($porcentaje >= 15) {
            return 'info';     // Azul: 15-29% inactivo
        } else {
            return 'success';  // Verde: Menos del 15% inactivo
        }
    }

    /**
     * Obtiene el revenue (ingresos) de este mes
     */
    private function getRevenueEsteMes(): float
    {
        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();

        // Revenue de membresías
        $revenueMembresias = Membresia::whereBetween('created_at', [$inicioMes, $finMes])
            ->sum('valor_pagado') ?: 0;

        // Revenue de ingresos ocasionales
        $revenueIngresosOcasionales = Ingreso::where('es_ocasional', true)
            ->whereBetween('fecha', [$inicioMes, $finMes])
            ->sum('valor_pagado') ?: 0;

        return $revenueMembresias + $revenueIngresosOcasionales;
    }

    /**
     * Obtiene el revenue del mes anterior
     */
    private function getRevenueMesAnterior(): float
    {
        $inicioMesAnterior = now()->subMonth()->startOfMonth();
        $finMesAnterior = now()->subMonth()->endOfMonth();

        // Revenue de membresías
        $revenueMembresias = Membresia::whereBetween('created_at', [$inicioMesAnterior, $finMesAnterior])
            ->sum('valor_pagado') ?: 0;

        // Revenue de ingresos ocasionales
        $revenueIngresosOcasionales = Ingreso::where('es_ocasional', true)
            ->whereBetween('fecha', [$inicioMesAnterior, $finMesAnterior])
            ->sum('valor_pagado') ?: 0;

        return $revenueMembresias + $revenueIngresosOcasionales;
    }

    /**
     * Genera la descripción de tendencia de revenue
     */
    private function getRevenueTendencia(float $actual, float $anterior): string
    {
        if ($anterior == 0) {
            return $actual > 0 ? 'Primer mes con ingresos' : 'Sin ingresos este mes';
        }

        $diferencia = $actual - $anterior;
        $porcentaje = round(($diferencia / $anterior) * 100);

        if ($diferencia > 0) {
            return "+$" . number_format($diferencia, 0, ',', '.') . " vs mes anterior (+{$porcentaje}%)";
        } elseif ($diferencia < 0) {
            return "-$" . number_format(abs($diferencia), 0, ',', '.') . " vs mes anterior ({$porcentaje}%)";
        } else {
            return "Igual que mes anterior";
        }
    }

    /**
     * Obtiene el icono de revenue
     */
    private function getRevenueIcon(float $actual, float $anterior): string
    {
        if ($anterior == 0) {
            return 'heroicon-m-banknotes';
        }

        $diferencia = $actual - $anterior;

        if ($diferencia > 0) {
            return 'heroicon-m-arrow-trending-up';
        } elseif ($diferencia < 0) {
            return 'heroicon-m-arrow-trending-down';
        } else {
            return 'heroicon-m-banknotes';
        }
    }

    /**
     * Obtiene el color de revenue
     */
    private function getRevenueColor(float $actual, float $anterior): string
    {
        if ($anterior == 0) {
            return $actual > 0 ? 'success' : 'gray';
        }

        $diferencia = $actual - $anterior;

        if ($diferencia > 0) {
            return 'success';
        } elseif ($diferencia < 0) {
            return 'danger';
        } else {
            return 'warning';
        }
    }

    /**
     * Obtiene la hora pico del día (últimos 7 días)
     */
    private function getHoraPico(): string
    {
        $hace7Dias = now()->subDays(7);

        // Detectar tipo de base de datos para usar la sintaxis correcta
        $driver = config('database.default');
        $connection = config("database.connections.{$driver}.driver");

        if ($connection === 'sqlite') {
            // SQLite: usar strftime
            $ingresosPorHora = Ingreso::where('fecha', '>=', $hace7Dias)
                ->selectRaw('strftime("%H", hora) as hora_extraida, COUNT(*) as total')
                ->groupByRaw('strftime("%H", hora)')
                ->orderBy('total', 'desc')
                ->first();
        } else {
            // PostgreSQL: usar EXTRACT
            $ingresosPorHora = Ingreso::where('fecha', '>=', $hace7Dias)
                ->selectRaw('EXTRACT(HOUR FROM hora) as hora_extraida, COUNT(*) as total')
                ->groupByRaw('EXTRACT(HOUR FROM hora)')
                ->orderBy('total', 'desc')
                ->first();
        }

        if (!$ingresosPorHora) {
            return 'Sin datos';
        }

        $hora = (int) $ingresosPorHora->hora_extraida;
        $horaFin = $hora + 1;

        return sprintf('%02d:00-%02d:00', $hora, $horaFin);
    }

    /**
     * Obtiene el porcentaje de concentración en la hora pico
     */
    private function getConcentracionHoraPico(): int
    {
        $hace7Dias = now()->subDays(7);

        $totalIngresos = Ingreso::where('fecha', '>=', $hace7Dias)->count();

        if ($totalIngresos == 0) {
            return 0;
        }

        // Detectar tipo de base de datos para usar la sintaxis correcta
        $driver = config('database.default');
        $connection = config("database.connections.{$driver}.driver");

        if ($connection === 'sqlite') {
            // SQLite: usar strftime
            $ingresosPorHora = Ingreso::where('fecha', '>=', $hace7Dias)
                ->selectRaw('strftime("%H", hora) as hora_extraida, COUNT(*) as total')
                ->groupByRaw('strftime("%H", hora)')
                ->orderBy('total', 'desc')
                ->first();
        } else {
            // PostgreSQL: usar EXTRACT
            $ingresosPorHora = Ingreso::where('fecha', '>=', $hace7Dias)
                ->selectRaw('EXTRACT(HOUR FROM hora) as hora_extraida, COUNT(*) as total')
                ->groupByRaw('EXTRACT(HOUR FROM hora)')
                ->orderBy('total', 'desc')
                ->first();
        }

        if (!$ingresosPorHora) {
            return 0;
        }

        return round(($ingresosPorHora->total / $totalIngresos) * 100);
    }

    /**
     * Obtiene el color basado en la concentración
     */
    private function getConcentracionColor(int $concentracion): string
    {
        if ($concentracion >= 40) {
            return 'danger';   // Rojo: Muy concentrado (problemático)
        } elseif ($concentracion >= 25) {
            return 'warning';  // Amarillo: Concentrado
        } elseif ($concentracion >= 15) {
            return 'success';  // Verde: Buena distribución
        } else {
            return 'info';     // Azul: Muy distribuido
        }
    }

    /**
     * Calcula la tasa de retención (últimos 30 días)
     */
    private function getTasaRetencion(): int
    {
        $hace30Dias = now()->subDays(30);

        // Membresías que vencieron en los últimos 30 días
        $membresasVencidas = Membresia::where('fecha_fin', '>=', $hace30Dias)
            ->where('fecha_fin', '<', now())
            ->count();

        if ($membresasVencidas == 0) {
            return 100; // Si no hay vencidas, retención perfecta
        }

        // De esas vencidas, cuántas se renovaron (usuario tiene membresía activa)
        $usuariosConVencidas = Membresia::where('fecha_fin', '>=', $hace30Dias)
            ->where('fecha_fin', '<', now())
            ->pluck('user_id')
            ->unique();

        $usuariosRenovados = $usuariosConVencidas->filter(function ($userId) {
            return Membresia::activas()->where('user_id', $userId)->exists();
        });

        return round(($usuariosRenovados->count() / $usuariosConVencidas->count()) * 100);
    }

    /**
     * Genera descripción de retención
     */
    private function getRetencionDescription(int $tasa): string
    {
        if ($tasa >= 90) {
            return 'Excelente retención de clientes';
        } elseif ($tasa >= 80) {
            return 'Buena retención de clientes';
        } elseif ($tasa >= 70) {
            return 'Retención promedio';
        } elseif ($tasa >= 60) {
            return 'Retención baja - revisar';
        } else {
            return 'Retención crítica - acción urgente';
        }
    }

    /**
     * Obtiene el color de retención
     */
    private function getRetencionColor(int $tasa): string
    {
        if ($tasa >= 85) {
            return 'success';  // Verde: Excelente
        } elseif ($tasa >= 75) {
            return 'info';     // Azul: Bueno
        } elseif ($tasa >= 65) {
            return 'warning';  // Amarillo: Regular
        } else {
            return 'danger';   // Rojo: Crítico
        }
    }

    /**
     * Obtiene el número de ingresos ocasionales este mes
     */
    private function getIngresosOcasionalesEsteMes(): int
    {
        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();

        return Ingreso::where('es_ocasional', true)
            ->whereBetween('fecha', [$inicioMes, $finMes])
            ->count();
    }
}
