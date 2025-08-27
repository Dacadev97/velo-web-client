<?php

namespace Tests\Unit;

use App\Models\Membresia;
use App\Models\User;
use App\Models\TipoMembresia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class MembresiaModelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private TipoMembresia $tipoMembresia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'nombre' => 'Juan Pérez',
            'documento' => '12345678',
            'email' => 'juan@test.com',
            'password' => bcrypt('password'),
            'telefono' => '3001234567',
            'direccion' => 'Calle 123',
            'contacto_emergencia' => 'María Pérez',
            'telefono_emergencia' => '3009876543',
            'fecha_nacimiento' => '1990-01-01',
            'tipo_sangre' => 'O+',
            'is_admin' => false,
            'tipo_usuario' => 'cliente',
        ]);

        $this->tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual',
            'duracion_dias' => 30,
            'precio' => 100000,
            'permite_congelacion' => true,
            'es_plan_escolar' => false,
        ]);
    }

    /** @test */
    public function estado_actual_retorna_activa_para_membresia_vigente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        $this->assertEquals('activa', $membresia->estado_actual);
        $this->assertTrue($membresia->esta_activa);
    }

    /** @test */
    public function estado_actual_retorna_vencida_para_membresia_expirada()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        $this->assertEquals('vencida', $membresia->estado_actual);
        $this->assertFalse($membresia->esta_activa);
    }

    /** @test */
    public function estado_actual_retorna_congelada_cuando_tiene_fecha_congelacion()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
            'fecha_congelacion' => now()->subDays(2),
        ]);

        $this->assertEquals('congelada', $membresia->estado_actual);
        $this->assertTrue($membresia->esta_congelada);
        $this->assertFalse($membresia->esta_activa);
    }

    /** @test */
    public function dias_restantes_calcula_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(15),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Usar un rango para evitar problemas de timing
        $this->assertGreaterThanOrEqual(14, $membresia->dias_restantes);
        $this->assertLessThanOrEqual(15, $membresia->dias_restantes);
    }

    /** @test */
    public function proxima_a_vencer_detecta_membresias_por_vencer()
    {
        // Membresía que vence en 5 días (próxima a vencer)
        $membresia1 = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(25),
            'fecha_fin' => now()->addDays(5),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Membresía que vence en 15 días (no próxima a vencer)
        $membresia2 = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(15),
            'fecha_fin' => now()->addDays(15),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        $this->assertTrue($membresia1->proxima_a_vencer);
        $this->assertFalse($membresia2->proxima_a_vencer);
    }

    /** @test */
    public function congelar_membresia_funciona_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        $resultado = $membresia->congelar('Viaje familiar');

        $this->assertTrue($resultado);
        $this->assertNotNull($membresia->fresh()->fecha_congelacion);
        $this->assertEquals('Viaje familiar', $membresia->fresh()->motivo_congelacion);
        $this->assertEquals('congelada', $membresia->fresh()->estado_actual);
    }

    /** @test */
    public function no_puede_congelar_membresia_ya_congelada()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
            'fecha_congelacion' => now()->subDays(1),
        ]);

        $resultado = $membresia->congelar('Otro motivo');

        $this->assertFalse($resultado);
    }

    /** @test */
    public function descongelar_extiende_fecha_fin_correctamente()
    {
        $fechaCongelacion = now()->subDays(5);
        $fechaFinOriginal = now()->addDays(20);

        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(10),
            'fecha_fin' => $fechaFinOriginal,
            'estado' => 'activa',
            'valor_pagado' => 100000,
            'fecha_congelacion' => $fechaCongelacion,
            'motivo_congelacion' => 'Test',
        ]);

        $resultado = $membresia->descongelar();

        $membresia->refresh();

        $this->assertTrue($resultado);
        $this->assertNull($membresia->fecha_congelacion);
        $this->assertNull($membresia->motivo_congelacion);
        $this->assertEquals(5, $membresia->dias_congelados);

        // La fecha fin debe extenderse por los días que estuvo congelada
        $fechaFinEsperada = $fechaFinOriginal->copy()->addDays(5);
        $this->assertEquals($fechaFinEsperada->toDateString(), $membresia->fecha_fin->toDateString());
    }

    /** @test */
    public function no_puede_descongelar_membresia_no_congelada()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        $resultado = $membresia->descongelar();

        $this->assertFalse($resultado);
    }

    /** @test */
    public function dias_congelados_actuales_calcula_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(10),
            'fecha_fin' => now()->addDays(20),
            'estado' => 'activa',
            'valor_pagado' => 100000,
            'fecha_congelacion' => now()->subDays(3),
        ]);

        $this->assertEquals(3, $membresia->dias_congelados_actuales);
    }

    /** @test */
    public function scope_activas_filtra_correctamente()
    {
        // Membresía activa
        $membresiaActiva = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Membresía vencida
        $membresiaVencida = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Membresía congelada
        $membresiaCongelada = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
            'fecha_congelacion' => now()->subDays(1),
        ]);

        $membresiasActivas = Membresia::activas()->get();

        $this->assertCount(1, $membresiasActivas);
        $this->assertEquals($membresiaActiva->id, $membresiasActivas->first()->id);
    }

    /** @test */
    public function estado_badge_color_retorna_colores_correctos()
    {
        // Activa
        $membresiaActiva = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Vencida
        $membresiaVencida = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Congelada
        $membresiaCongelada = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 100000,
            'fecha_congelacion' => now()->subDays(1),
        ]);

        $this->assertEquals('success', $membresiaActiva->estado_badge_color);
        $this->assertEquals('danger', $membresiaVencida->estado_badge_color);
        $this->assertEquals('warning', $membresiaCongelada->estado_badge_color);
    }

    /** @test */
    public function modelo_maneja_correctamente_relaciones()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        // Verificar relaciones
        $this->assertInstanceOf(User::class, $membresia->usuario);
        $this->assertInstanceOf(TipoMembresia::class, $membresia->tipoMembresia);
        $this->assertEquals($this->user->id, $membresia->usuario->id);
        $this->assertEquals($this->tipoMembresia->id, $membresia->tipoMembresia->id);
    }

    /** @test */
    public function modelo_valida_datos_correctamente()
    {
        // Test que los campos requeridos existen
        $membresia = new Membresia();
        $fillable = $membresia->getFillable();

        $expectedFields = [
            'user_id',
            'tipo_membresia_id',
            'fecha_inicio',
            'fecha_fin',
            'estado',
            'valor_pagado',
            'grupo_familiar_id',
            'convenio_id',
            'usos_restantes',
            'dias_congelados',
            'fecha_congelacion',
            'fecha_descongelacion',
            'motivo_congelacion'
        ];

        foreach ($expectedFields as $field) {
            $this->assertContains($field, $fillable, "Campo {$field} debería estar en fillable");
        }
    }

    /** @test */
    public function casts_funcionan_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->user->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-01-31',
            'estado' => 'activa',
            'valor_pagado' => '150000.50',
            'fecha_congelacion' => '2025-01-15',
        ]);

        // Verificar casts
        $this->assertInstanceOf(\Carbon\Carbon::class, $membresia->fecha_inicio);
        $this->assertInstanceOf(\Carbon\Carbon::class, $membresia->fecha_fin);
        $this->assertInstanceOf(\Carbon\Carbon::class, $membresia->fecha_congelacion);
        $this->assertEquals(150000.50, $membresia->valor_pagado);
    }
}
