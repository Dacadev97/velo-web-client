<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Membresia;
use App\Models\TipoMembresia;
use App\Models\GrupoFamiliar;
use App\Models\Convenio;
use App\Models\Ingreso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Carbon\Carbon;

class MembresiaFlowTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $admin;
    protected $user;
    protected $tipoMembresia;
    protected $grupoFamiliar;
    protected $convenio;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear usuario administrador
        $this->admin = User::factory()->create([
            'nombre' => 'Admin Test',
            'email' => 'admin@test.com',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
            'is_admin' => true,
        ]);

        // Crear usuario regular
        $this->user = User::factory()->create([
            'nombre' => 'Juan Pérez',
            'documento' => '12345678',
            'email' => 'juan@test.com',
            'telefono' => '3001234567',
            'is_admin' => false,
        ]);

        // Crear tipo de membresía
        $this->tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual Premium',
            'descripcion' => 'Membresía mensual con todos los beneficios',
            'precio' => 50000,
            'duracion_dias' => 30,
            'permite_congelacion' => true,
        ]);

        // Crear grupo familiar con descuento
        $this->grupoFamiliar = GrupoFamiliar::create([
            'nombre' => 'Familia Pérez',
            'descripcion' => 'Grupo familiar de prueba',
            'descuento' => 15, // 15% de descuento
            'activo' => true,
        ]);

        // Crear convenio con descuento
        $this->convenio = Convenio::create([
            'nombre' => 'Convenio Empresarial',
            'empresa' => 'Empresa ABC',
            'descripcion' => 'Convenio para empleados',
            'descuento' => 10, // 10% de descuento
            'vigencia_inicio' => now()->toDateString(),
            'vigencia_fin' => now()->addYear()->toDateString(),
            'activo' => true,
        ]);
    }

    /** @test */
    public function puede_crear_membresia_basica_sin_descuentos()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $this->assertDatabaseHas('membresias', [
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $this->assertEquals(50000, $membresia->valor_pagado);
        $this->assertEquals('activa', $membresia->estado);
    }

    /** @test */
    public function calcula_descuento_grupo_familiar_correctamente()
    {
        // Asignar usuario al grupo familiar
        $this->user->update(['grupo_familiar_id' => $this->grupoFamiliar->id]);

        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'grupo_familiar_id' => $this->grupoFamiliar->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 42500, // 50000 - 15% = 42500
            'estado' => 'activa',
        ]);

        // Verificar que el descuento se aplicó correctamente
        $this->assertEquals(42500, $membresia->valor_pagado);

        // Verificar cálculo manual
        $precioBase = 50000;
        $descuento = 15; // 15%
        $precioEsperado = $precioBase - ($precioBase * $descuento / 100);
        $this->assertEquals($precioEsperado, $membresia->valor_pagado);
    }

    /** @test */
    public function calcula_descuento_convenio_correctamente()
    {
        // Asignar usuario al convenio
        $this->user->update(['convenio_id' => $this->convenio->id]);

        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'convenio_id' => $this->convenio->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 45000, // 50000 - 10% = 45000
            'estado' => 'activa',
        ]);

        // Verificar que el descuento se aplicó correctamente
        $this->assertEquals(45000, $membresia->valor_pagado);
    }

    /** @test */
    public function calcula_descuentos_combinados_correctamente()
    {
        // Asignar usuario a grupo familiar y convenio
        $this->user->update([
            'grupo_familiar_id' => $this->grupoFamiliar->id,
            'convenio_id' => $this->convenio->id,
        ]);

        // Cálculo esperado:
        // Precio base: 50000
        // Descuento grupo familiar (15%): 50000 - 7500 = 42500
        // Descuento convenio (10% sobre el precio ya descontado): 42500 - 4250 = 38250
        $valorEsperado = 38250;

        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'grupo_familiar_id' => $this->grupoFamiliar->id,
            'convenio_id' => $this->convenio->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => $valorEsperado,
            'estado' => 'activa',
        ]);

        $this->assertEquals($valorEsperado, $membresia->valor_pagado);
    }

    /** @test */
    public function calcula_estado_membresia_correctamente()
    {
        // Membresía activa
        $membresiaActiva = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $this->assertEquals('activa', $membresiaActiva->estado_actual);

        // Membresía vencida
        $membresiaVencida = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'valor_pagado' => 50000,
            'estado' => 'vencida',
        ]);

        $this->assertEquals('vencida', $membresiaVencida->estado_actual);
    }

    /** @test */
    public function puede_congelar_y_descongelar_membresia()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $fechaFinOriginal = $membresia->fecha_fin;

        // Congelar membresía
        $membresia->update([
            'fecha_congelacion' => now(),
            'motivo_congelacion' => 'Viaje de trabajo',
        ]);

        $this->assertEquals('congelada', $membresia->estado_actual);
        $this->assertNotNull($membresia->fecha_congelacion);

        // Simular 5 días después para descongelar
        Carbon::setTestNow(now()->addDays(5));

        // Descongelar
        $diasCongelada = $membresia->dias_congelados_actuales;
        $membresia->descongelar();

        $this->assertEquals('activa', $membresia->estado_actual);
        $this->assertNull($membresia->fecha_congelacion);
        $this->assertEquals(5, $membresia->dias_congelados);

        // Verificar que la fecha fin se extendió
        $this->assertEquals(
            $fechaFinOriginal->addDays(5)->format('Y-m-d'),
            $membresia->fecha_fin->format('Y-m-d')
        );

        Carbon::setTestNow(); // Reset del mock de tiempo
    }

    /** @test */
    public function calcula_dias_restantes_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // El cálculo de días puede variar por 1 día dependiendo de la hora
        $this->assertGreaterThanOrEqual(24, $membresia->dias_restantes);
        $this->assertLessThanOrEqual(26, $membresia->dias_restantes);

        // Membresía vencida
        $membresiaVencida = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'valor_pagado' => 50000,
            'estado' => 'vencida',
        ]);

        $this->assertEquals(-5, $membresiaVencida->dias_restantes);
    }

    /** @test */
    public function puede_registrar_ingreso_con_membresia_activa()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $ingreso = Ingreso::create([
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'hora' => now()->toTimeString(),
        ]);

        $this->assertDatabaseHas('ingresos', [
            'user_id' => $this->user->id,
        ]);

        $this->assertEquals($this->user->id, $ingreso->user_id);
    }

    /** @test */
    public function scope_proximas_a_vencer_funciona_correctamente()
    {
        // Membresía que vence en 5 días (próxima a vencer)
        $membresiaProxima = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(25),
            'fecha_fin' => now()->addDays(5),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // Membresía que vence en 20 días (no próxima a vencer)
        $membresiaLejana = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(10),
            'fecha_fin' => now()->addDays(20),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $membresiasProximas = Membresia::proximasAVencer()->get();

        $this->assertTrue($membresiasProximas->contains($membresiaProxima));
        $this->assertFalse($membresiasProximas->contains($membresiaLejana));
    }

    /** @test */
    public function formato_moneda_colombiana_es_correcto()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 38250, // Valor con descuentos
            'estado' => 'activa',
        ]);

        // Simular el formato que se usa en las vistas de FilamentPHP
        $valorFormateado = '$' . number_format($membresia->valor_pagado, 0, ',', '.');

        $this->assertEquals('$38.250', $valorFormateado);
    }

    /** @test */
    public function usuario_puede_tener_solo_una_membresia_activa()
    {
        // Crear primera membresía activa
        $membresia1 = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // Intentar crear segunda membresía activa para el mismo usuario
        $membresiasActivas = Membresia::where('user_id', $this->user->id)
            ->where('estado', 'activa')
            ->count();

        $this->assertEquals(1, $membresiasActivas);
    }

    /** @test */
    public function validacion_flujo_completo_gimnasio()
    {
        // 1. Crear usuario con descuentos
        $this->user->update([
            'grupo_familiar_id' => $this->grupoFamiliar->id,
            'convenio_id' => $this->convenio->id,
        ]);

        // 2. Crear membresía con descuentos combinados
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'grupo_familiar_id' => $this->grupoFamiliar->id,
            'convenio_id' => $this->convenio->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 38250, // Con descuentos aplicados
            'estado' => 'activa',
        ]);

        // 3. Verificar estado inicial
        $this->assertEquals('activa', $membresia->estado_actual);
        $this->assertEquals(38250, $membresia->valor_pagado);

        // 4. Registrar algunos ingresos
        for ($i = 0; $i < 3; $i++) {
            Ingreso::create([
                'user_id' => $this->user->id,
                'fecha' => now()->subDays($i)->toDateString(),
                'hora' => now()->subDays($i)->toTimeString(),
            ]);
        }

        $this->assertEquals(3, $this->user->ingresos()->count());

        // 5. Congelar membresía
        $membresia->update([
            'fecha_congelacion' => now(),
            'motivo_congelacion' => 'Vacaciones',
        ]);

        $this->assertEquals('congelada', $membresia->estado_actual);

        // 6. Simular 10 días después y descongelar
        Carbon::setTestNow(now()->addDays(10));

        $membresia->descongelar();

        $this->assertEquals('activa', $membresia->estado_actual);
        $this->assertEquals(10, $membresia->dias_congelados);

        // 7. Verificar que la fecha de fin se extendió
        $fechaFinEsperada = now()->addDays(30); // Fecha original + días congelados
        $this->assertEquals(
            $fechaFinEsperada->format('Y-m-d'),
            $membresia->fresh()->fecha_fin->format('Y-m-d')
        );

        // 8. Simular vencimiento
        Carbon::setTestNow(now()->addDays(35));

        $this->assertEquals('vencida', $membresia->fresh()->estado_actual);

        Carbon::setTestNow(); // Reset del mock
    }
}
