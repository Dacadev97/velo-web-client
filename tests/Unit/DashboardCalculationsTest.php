<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Livewire\EstadisticasGimnasio;

/**
 * Tests para funciones de cálculo del dashboard que no requieren base de datos
 */
class DashboardCalculationsTest extends TestCase
{
    private EstadisticasGimnasio $widget;

    protected function setUp(): void
    {
        parent::setUp();
        $this->widget = new EstadisticasGimnasio();
    }

    /** @test */
    public function dashboard_widget_can_be_instantiated()
    {
        $this->assertInstanceOf(EstadisticasGimnasio::class, $this->widget);
    }

    /** @test */
    public function aforo_color_calculation_works_correctly()
    {
        // Test cuando no hay membresías activas
        $this->assertEquals('gray', $this->invokePrivateMethod('getAforoColor', [0, 0, 50]));

        // Test límite físico (danger)
        $this->assertEquals('danger', $this->invokePrivateMethod('getAforoColor', [46, 50, 50])); // 92% vs aforo
        $this->assertEquals('danger', $this->invokePrivateMethod('getAforoColor', [45, 50, 50])); // 90% vs aforo

        // Test alto aforo (warning)
        $this->assertEquals('warning', $this->invokePrivateMethod('getAforoColor', [41, 50, 50])); // 82% vs aforo
        $this->assertEquals('warning', $this->invokePrivateMethod('getAforoColor', [40, 50, 50])); // 80% vs aforo

        // Test buena participación (success)
        $this->assertEquals('success', $this->invokePrivateMethod('getAforoColor', [30, 50, 50])); // 60% vs membresías
        $this->assertEquals('success', $this->invokePrivateMethod('getAforoColor', [35, 50, 70])); // 70% vs membresías, 50% vs aforo

        // Test participación moderada (info)
        $this->assertEquals('info', $this->invokePrivateMethod('getAforoColor', [15, 50, 50])); // 30% vs membresías
        $this->assertEquals('info', $this->invokePrivateMethod('getAforoColor', [20, 50, 70])); // 40% vs membresías, 28% vs aforo

        // Test baja participación (gray)
        $this->assertEquals('gray', $this->invokePrivateMethod('getAforoColor', [5, 50, 50])); // 10% vs membresías
        $this->assertEquals('gray', $this->invokePrivateMethod('getAforoColor', [1, 50, 50])); // 2% vs membresías
    }

    /** @test */
    public function retencion_color_calculation_works_correctly()
    {
        // Excelente retención (>= 85%)
        $this->assertEquals('success', $this->invokePrivateMethod('getRetencionColor', [100]));
        $this->assertEquals('success', $this->invokePrivateMethod('getRetencionColor', [90]));
        $this->assertEquals('success', $this->invokePrivateMethod('getRetencionColor', [85]));

        // Buena retención (75-84%)
        $this->assertEquals('info', $this->invokePrivateMethod('getRetencionColor', [84]));
        $this->assertEquals('info', $this->invokePrivateMethod('getRetencionColor', [80]));
        $this->assertEquals('info', $this->invokePrivateMethod('getRetencionColor', [75]));

        // Retención regular (65-74%)
        $this->assertEquals('warning', $this->invokePrivateMethod('getRetencionColor', [74]));
        $this->assertEquals('warning', $this->invokePrivateMethod('getRetencionColor', [70]));
        $this->assertEquals('warning', $this->invokePrivateMethod('getRetencionColor', [65]));

        // Retención crítica (< 65%)
        $this->assertEquals('danger', $this->invokePrivateMethod('getRetencionColor', [64]));
        $this->assertEquals('danger', $this->invokePrivateMethod('getRetencionColor', [50]));
        $this->assertEquals('danger', $this->invokePrivateMethod('getRetencionColor', [0]));
    }

    /** @test */
    public function revenue_tendencia_calculation_works_correctly()
    {
        // Test con mes anterior = 0 (primer mes)
        $tendencia = $this->invokePrivateMethod('getRevenueTendencia', [100000, 0]);
        $this->assertEquals('Primer mes con ingresos', $tendencia);

        // Test sin ingresos y mes anterior = 0
        $tendencia = $this->invokePrivateMethod('getRevenueTendencia', [0, 0]);
        $this->assertEquals('Sin ingresos este mes', $tendencia);

        // Test con crecimiento
        $tendencia = $this->invokePrivateMethod('getRevenueTendencia', [120000, 100000]);
        $this->assertStringContainsString('+$20.000', $tendencia);
        $this->assertStringContainsString('+20%', $tendencia);

        // Test con crecimiento alto
        $tendencia = $this->invokePrivateMethod('getRevenueTendencia', [200000, 100000]);
        $this->assertStringContainsString('+$100.000', $tendencia);
        $this->assertStringContainsString('+100%', $tendencia);

        // Test con decrecimiento
        $tendencia = $this->invokePrivateMethod('getRevenueTendencia', [80000, 100000]);
        $this->assertStringContainsString('-$20.000', $tendencia);
        $this->assertStringContainsString('-20%', $tendencia);

        // Test sin cambio
        $tendencia = $this->invokePrivateMethod('getRevenueTendencia', [100000, 100000]);
        $this->assertEquals('Igual que mes anterior', $tendencia);
    }

    /** @test */
    public function concentracion_color_calculation_works_correctly()
    {
        // Muy concentrado - problemático (>= 40%)
        $this->assertEquals('danger', $this->invokePrivateMethod('getConcentracionColor', [50]));
        $this->assertEquals('danger', $this->invokePrivateMethod('getConcentracionColor', [40]));

        // Concentrado (25-39%)
        $this->assertEquals('warning', $this->invokePrivateMethod('getConcentracionColor', [39]));
        $this->assertEquals('warning', $this->invokePrivateMethod('getConcentracionColor', [30]));
        $this->assertEquals('warning', $this->invokePrivateMethod('getConcentracionColor', [25]));

        // Buena distribución (15-24%)
        $this->assertEquals('success', $this->invokePrivateMethod('getConcentracionColor', [24]));
        $this->assertEquals('success', $this->invokePrivateMethod('getConcentracionColor', [20]));
        $this->assertEquals('success', $this->invokePrivateMethod('getConcentracionColor', [15]));

        // Muy distribuido (< 15%)
        $this->assertEquals('info', $this->invokePrivateMethod('getConcentracionColor', [14]));
        $this->assertEquals('info', $this->invokePrivateMethod('getConcentracionColor', [10]));
        $this->assertEquals('info', $this->invokePrivateMethod('getConcentracionColor', [5]));
    }

    /** @test */
    public function inactivas_color_calculation_works_correctly()
    {
        // Sin membresías activas
        $this->assertEquals('gray', $this->invokePrivateMethod('getInactivasColor', [0, 0]));

        // Crítico (>= 50% inactivas)
        $this->assertEquals('danger', $this->invokePrivateMethod('getInactivasColor', [25, 50])); // 50%
        $this->assertEquals('danger', $this->invokePrivateMethod('getInactivasColor', [30, 50])); // 60%

        // Preocupante (30-49% inactivas)
        $this->assertEquals('warning', $this->invokePrivateMethod('getInactivasColor', [24, 50])); // 48%
        $this->assertEquals('warning', $this->invokePrivateMethod('getInactivasColor', [15, 50])); // 30%

        // Moderado (15-29% inactivas)
        $this->assertEquals('info', $this->invokePrivateMethod('getInactivasColor', [14, 50])); // 28%
        $this->assertEquals('info', $this->invokePrivateMethod('getInactivasColor', [10, 50])); // 20%
        $this->assertEquals('info', $this->invokePrivateMethod('getInactivasColor', [8, 50])); // 16%

        // Excelente (< 15% inactivas)
        $this->assertEquals('success', $this->invokePrivateMethod('getInactivasColor', [7, 50])); // 14%
        $this->assertEquals('success', $this->invokePrivateMethod('getInactivasColor', [5, 50])); // 10%
        $this->assertEquals('success', $this->invokePrivateMethod('getInactivasColor', [0, 50])); // 0%
    }

    /** @test */
    public function revenue_icon_calculation_works_correctly()
    {
        // Sin mes anterior
        $this->assertEquals('heroicon-m-banknotes', $this->invokePrivateMethod('getRevenueIcon', [100000, 0]));

        // Crecimiento
        $this->assertEquals('heroicon-m-arrow-trending-up', $this->invokePrivateMethod('getRevenueIcon', [120000, 100000]));

        // Decrecimiento
        $this->assertEquals('heroicon-m-arrow-trending-down', $this->invokePrivateMethod('getRevenueIcon', [80000, 100000]));

        // Sin cambio
        $this->assertEquals('heroicon-m-banknotes', $this->invokePrivateMethod('getRevenueIcon', [100000, 100000]));
    }

    /** @test */
    public function revenue_color_calculation_works_correctly()
    {
        // Sin mes anterior, con ingresos
        $this->assertEquals('success', $this->invokePrivateMethod('getRevenueColor', [100000, 0]));

        // Sin mes anterior, sin ingresos
        $this->assertEquals('gray', $this->invokePrivateMethod('getRevenueColor', [0, 0]));

        // Crecimiento
        $this->assertEquals('success', $this->invokePrivateMethod('getRevenueColor', [120000, 100000]));

        // Decrecimiento
        $this->assertEquals('danger', $this->invokePrivateMethod('getRevenueColor', [80000, 100000]));

        // Sin cambio
        $this->assertEquals('warning', $this->invokePrivateMethod('getRevenueColor', [100000, 100000]));
    }

    /** @test */
    public function retencion_description_generation_works_correctly()
    {
        $this->assertEquals('Excelente retención de clientes', $this->invokePrivateMethod('getRetencionDescription', [95]));
        $this->assertEquals('Excelente retención de clientes', $this->invokePrivateMethod('getRetencionDescription', [90]));

        $this->assertEquals('Buena retención de clientes', $this->invokePrivateMethod('getRetencionDescription', [85]));
        $this->assertEquals('Buena retención de clientes', $this->invokePrivateMethod('getRetencionDescription', [80]));

        $this->assertEquals('Retención promedio', $this->invokePrivateMethod('getRetencionDescription', [75]));
        $this->assertEquals('Retención promedio', $this->invokePrivateMethod('getRetencionDescription', [70]));

        $this->assertEquals('Retención baja - revisar', $this->invokePrivateMethod('getRetencionDescription', [65]));
        $this->assertEquals('Retención baja - revisar', $this->invokePrivateMethod('getRetencionDescription', [60]));

        $this->assertEquals('Retención crítica - acción urgente', $this->invokePrivateMethod('getRetencionDescription', [55]));
        $this->assertEquals('Retención crítica - acción urgente', $this->invokePrivateMethod('getRetencionDescription', [30]));
        $this->assertEquals('Retención crítica - acción urgente', $this->invokePrivateMethod('getRetencionDescription', [0]));
    }

    /** @test */
    public function tendencia_semanal_calculation_works_correctly()
    {
        // Sin semana anterior
        $this->assertEquals('Primera semana con datos', $this->invokePrivateMethod('getTendenciaSemanal', [10, 0]));
        $this->assertEquals('Sin ingresos esta semana', $this->invokePrivateMethod('getTendenciaSemanal', [0, 0]));

        // Con crecimiento
        $tendencia = $this->invokePrivateMethod('getTendenciaSemanal', [15, 10]);
        $this->assertStringContainsString('+5 vs semana anterior', $tendencia);
        $this->assertStringContainsString('+50%', $tendencia);

        // Con decrecimiento
        $tendencia = $this->invokePrivateMethod('getTendenciaSemanal', [8, 10]);
        $this->assertStringContainsString('-2 vs semana anterior', $tendencia);
        $this->assertStringContainsString('-20%', $tendencia);

        // Sin cambio
        $this->assertEquals('Igual que semana anterior', $this->invokePrivateMethod('getTendenciaSemanal', [10, 10]));
    }

    /** @test */
    public function tendencia_icon_calculation_works_correctly()
    {
        // Sin semana anterior
        $this->assertEquals('heroicon-m-calendar-days', $this->invokePrivateMethod('getTendenciaIcon', [10, 0]));

        // Crecimiento
        $this->assertEquals('heroicon-m-arrow-trending-up', $this->invokePrivateMethod('getTendenciaIcon', [15, 10]));

        // Decrecimiento
        $this->assertEquals('heroicon-m-arrow-trending-down', $this->invokePrivateMethod('getTendenciaIcon', [8, 10]));

        // Sin cambio
        $this->assertEquals('heroicon-m-minus', $this->invokePrivateMethod('getTendenciaIcon', [10, 10]));
    }

    /** @test */
    public function tendencia_color_calculation_works_correctly()
    {
        // Sin semana anterior
        $this->assertEquals('info', $this->invokePrivateMethod('getTendenciaColor', [10, 0]));

        // Crecimiento
        $this->assertEquals('success', $this->invokePrivateMethod('getTendenciaColor', [15, 10]));

        // Decrecimiento
        $this->assertEquals('danger', $this->invokePrivateMethod('getTendenciaColor', [8, 10]));

        // Sin cambio
        $this->assertEquals('warning', $this->invokePrivateMethod('getTendenciaColor', [10, 10]));
    }

    /**
     * Invocar método privado para pruebas
     */
    private function invokePrivateMethod(string $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass($this->widget);
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($this->widget, $parameters);
    }
}
