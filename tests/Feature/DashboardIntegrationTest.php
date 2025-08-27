<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Membresia;
use App\Models\Ingreso;
use App\Models\TipoMembresia;
use App\Models\Configuracion;
use App\Livewire\EstadisticasGimnasio;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DashboardIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private array $testUsers = [];
    private TipoMembresia $tipoMembresia;

    protected function setUp(): void
    {
        parent::setUp();

        // Configurar aforo máximo para pruebas
        Configuracion::create([
            'clave' => 'aforo_maximo',
            'valor' => '50',
            'descripcion' => 'Aforo máximo del gimnasio',
            'tipo' => 'number',
        ]);

        $this->createTestData();
    }

    /** @test */
    public function dashboard_widget_se_puede_instanciar_con_datos_reales()
    {
        $widget = new EstadisticasGimnasio();
        $this->assertInstanceOf(EstadisticasGimnasio::class, $widget);
    }

    /** @test */
    public function dashboard_retorna_numero_correcto_de_stats()
    {
        $widget = new EstadisticasGimnasio();
        $stats = $this->invokePrivateMethod($widget, 'getStats');

        $this->assertCount(10, $stats, 'El dashboard debe retornar exactamente 10 stats');
    }

    /** @test */
    public function calculo_usuarios_registrados_es_correcto()
    {
        $expectedCount = User::where('is_admin', false)->count();
        $this->assertEquals(3, $expectedCount, 'Deberían existir 3 usuarios de prueba');

        $widget = new EstadisticasGimnasio();
        $stats = $this->invokePrivateMethod($widget, 'getStats');

        // El último stat debe ser "Usuarios Registrados"
        $usuariosRegistradosStat = $stats[9];
        $this->assertStringContainsString((string)$expectedCount, $this->getStatValue($usuariosRegistradosStat));
    }

    /** @test */
    public function calculo_membresias_activas_es_correcto()
    {
        // Contar membresías activas manualmente
        $expectedCount = Membresia::where('fecha_fin', '>', now())->count();
        $this->assertGreaterThan(0, $expectedCount, 'Debería haber membresías activas');

        $widget = new EstadisticasGimnasio();
        $stats = $this->invokePrivateMethod($widget, 'getStats');

        // El tercer stat debe ser "Membresías Activas"
        $membresiaActivasStat = $stats[2];
        $this->assertStringContainsString((string)$expectedCount, $this->getStatValue($membresiaActivasStat));
    }

    /** @test */
    public function calculo_ingresos_hoy_es_correcto()
    {
        $expectedCount = Ingreso::whereDate('fecha', today())->count();
        $this->assertGreaterThan(0, $expectedCount, 'Debería haber ingresos hoy');

        $widget = new EstadisticasGimnasio();
        $stats = $this->invokePrivateMethod($widget, 'getStats');

        // El sexto stat debe ser "Aforo Actual" que incluye ingresos hoy
        $aforoActualStat = $stats[5];
        $this->assertStringContainsString((string)$expectedCount, $this->getStatValue($aforoActualStat));
    }

    /** @test */
    public function calculo_revenue_este_mes_es_correcto()
    {
        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();

        $expectedRevenue = Membresia::whereBetween('created_at', [$inicioMes, $finMes])
            ->sum('valor_pagado') ?: 0;

        $this->assertGreaterThan(0, $expectedRevenue, 'Debería haber revenue este mes');

        $widget = new EstadisticasGimnasio();
        $revenue = $this->invokePrivateMethod($widget, 'getRevenueEsteMes');

        $this->assertEquals($expectedRevenue, $revenue, 'El cálculo de revenue debe ser correcto');
    }

    /** @test */
    public function calculo_ingresos_esta_semana_es_correcto()
    {
        $inicioSemana = now()->startOfWeek();
        $finSemana = now()->endOfWeek();

        $expectedCount = Ingreso::whereBetween('fecha', [$inicioSemana, $finSemana])->count();
        $this->assertGreaterThan(0, $expectedCount, 'Debería haber ingresos esta semana');

        $widget = new EstadisticasGimnasio();
        $ingresosEstaSemana = $this->invokePrivateMethod($widget, 'getIngresosEstaSemana');

        $this->assertEquals($expectedCount, $ingresosEstaSemana, 'El cálculo de ingresos esta semana debe ser correcto');
    }

    /** @test */
    public function tasa_retencion_maneja_sin_vencidas_correctamente()
    {
        // Eliminar todas las membresías vencidas
        Membresia::where('fecha_fin', '<', now())->delete();

        $widget = new EstadisticasGimnasio();
        $tasaRetencion = $this->invokePrivateMethod($widget, 'getTasaRetencion');

        $this->assertEquals(100, $tasaRetencion, 'Sin membresías vencidas, la retención debe ser 100%');
    }

    /** @test */
    public function dashboard_stats_tienen_estructura_requerida()
    {
        $widget = new EstadisticasGimnasio();
        $stats = $this->invokePrivateMethod($widget, 'getStats');

        foreach ($stats as $index => $stat) {
            $this->assertNotNull($stat, "El stat #{$index} no debe ser null");
            $this->assertInstanceOf(\Filament\Widgets\StatsOverviewWidget\Stat::class, $stat);
        }
    }

    /** @test */
    public function stats_estan_en_orden_correcto_por_importancia()
    {
        $widget = new EstadisticasGimnasio();
        $stats = $this->invokePrivateMethod($widget, 'getStats');

        // Verificar que los primeros 3 son los críticos
        $criticalStats = [
            'Este Mes', // Puede ser "Revenue Este Mes" o "Recaudo Este Mes"
            'Retención',
            'Membresías Activas'
        ];

        foreach ($criticalStats as $index => $expectedLabel) {
            $statLabel = $this->getStatLabel($stats[$index]);
            $this->assertStringContainsString(
                $expectedLabel,
                $statLabel,
                "El stat crítico en posición {$index} debe ser '{$expectedLabel}'"
            );
        }
    }

    /** @test */
    public function calculo_membresias_inactivas_es_correcto()
    {
        $hace7Dias = now()->subDays(7);

        // Usuarios con membresías activas
        $usuariosConMembresiasActivas = Membresia::where('fecha_fin', '>', now())->pluck('user_id');

        // Usuarios con ingresos recientes
        $usuariosConIngresosRecientes = Ingreso::where('fecha', '>=', $hace7Dias)
            ->pluck('user_id')
            ->unique();

        $expectedCount = $usuariosConMembresiasActivas->diff($usuariosConIngresosRecientes)->count();

        $widget = new EstadisticasGimnasio();
        $membresiasInactivas = $this->invokePrivateMethod($widget, 'getMembresiasInactivas');

        $this->assertEquals($expectedCount, $membresiasInactivas, 'El cálculo de membresías inactivas debe ser correcto');
    }

    /**
     * Crear datos de prueba básicos
     */
    private function createTestData(): void
    {
        // Crear tipo de membresía
        $this->tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual Test',
            'duracion_dias' => 30,
            'precio' => 100000,
            'permite_congelacion' => true,
            'es_plan_escolar' => false,
        ]);

        // Crear usuarios de prueba
        for ($i = 1; $i <= 3; $i++) {
            $user = User::create([
                'nombre' => "Usuario Test {$i}",
                'documento' => "1000000{$i}",
                'email' => "test{$i}@test.com",
                'password' => Hash::make('password'),
                'telefono' => "300000000{$i}",
                'direccion' => "Dirección Test {$i}",
                'contacto_emergencia' => "Emergencia Test {$i}",
                'telefono_emergencia' => "310000000{$i}",
                'fecha_nacimiento' => '1990-01-01',
                'tipo_sangre' => 'O+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]);

            $this->testUsers[] = $user;

            // Crear membresía activa para cada usuario
            Membresia::create([
                'user_id' => $user->id,
                'tipo_membresia_id' => $this->tipoMembresia->id,
                'fecha_inicio' => now()->subDays(10),
                'fecha_fin' => now()->addDays(20),
                'estado' => 'activa',
                'valor_pagado' => 100000,
                'created_at' => now()->startOfMonth()->addDays(5),
            ]);

            // Crear algunos ingresos
            Ingreso::create([
                'user_id' => $user->id,
                'fecha' => today(),
                'hora' => now()->setTime(8 + $i, 0),
            ]);
        }

        // Crear una membresía próxima a vencer
        Membresia::create([
            'user_id' => $this->testUsers[0]->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(25),
            'fecha_fin' => now()->addDays(3), // Vence en 3 días
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);
    }

    /**
     * Invocar método privado para pruebas
     */
    private function invokePrivateMethod($object, $methodName, $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($object, $parameters);
    }

    /**
     * Obtener el valor de un stat (método helper)
     */
    private function getStatValue($stat): string
    {
        $reflection = new \ReflectionClass($stat);
        $property = $reflection->getProperty('value');
        $property->setAccessible(true);
        return (string) $property->getValue($stat);
    }

    /**
     * Obtener el label de un stat (método helper)
     */
    private function getStatLabel($stat): string
    {
        $reflection = new \ReflectionClass($stat);
        $property = $reflection->getProperty('label');
        $property->setAccessible(true);
        return (string) $property->getValue($stat);
    }
}
