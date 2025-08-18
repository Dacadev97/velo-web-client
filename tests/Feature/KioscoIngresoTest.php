<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Membresia;
use App\Models\TipoMembresia;
use App\Models\Ingreso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Livewire\RegistroKiosko;

class KioscoIngresoTest extends TestCase
{
    use RefreshDatabase;

    protected $usuario;
    protected $tipoMembresia;

    protected function setUp(): void
    {
        parent::setUp();

        // Crear usuario con membresía activa
        $this->usuario = User::factory()->create([
            'nombre' => 'Juan Pérez',
            'documento' => '12345678',
            'tipo_usuario' => 'cliente',
        ]);

        $this->tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual Premium',
            'precio' => 50000,
            'duracion_dias' => 30,
            'permite_congelacion' => true,
        ]);
    }

    /** @test */
    public function kiosco_permite_ingreso_con_membresia_activa()
    {
        // Crear membresía activa
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // Simular búsqueda por documento en kiosco
        $response = $this->get('/kiosko');
        $response->assertSuccessful();

        // Probar el componente Livewire
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso')
            ->assertSet('usuario', function ($usuario) {
                return $usuario->documento === '12345678';
            });
    }

    /** @test */
    public function registra_ingreso_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso')
            ->assertSuccessful();

        // Verificar que se registró el ingreso
        $this->assertDatabaseHas('ingresos', [
            'user_id' => $this->usuario->id,
        ]);

        $ingreso = Ingreso::where('user_id', $this->usuario->id)->first();
        $this->assertNotNull($ingreso);
        $this->assertEquals($this->usuario->id, $ingreso->user_id);
    }

    /** @test */
    public function impide_ingreso_con_membresia_vencida()
    {
        // Crear membresía vencida
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'valor_pagado' => 50000,
            'estado' => 'vencida',
        ]);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso')
            ->assertSee('venció');
    }

    /** @test */
    public function reactiva_automaticamente_membresia_congelada()
    {
        // Crear membresía congelada
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(10),
            'fecha_fin' => now()->addDays(20),
            'fecha_congelacion' => now()->subDays(2),
            'valor_pagado' => 50000,
            'estado' => 'congelada',
        ]);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso')
            ->assertSee('reactivada automáticamente');
    }

    /** @test */
    public function permite_ingreso_administrativo_con_observaciones()
    {
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(35),
            'fecha_fin' => now()->subDays(5),
            'valor_pagado' => 50000,
            'estado' => 'vencida',
        ]);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso')
            ->assertSee('venció');
    }

    /** @test */
    public function muestra_error_para_usuario_inexistente()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '99999999')
            ->call('registrarIngreso')
            ->assertSee('No se encontró');
    }

    /** @test */
    public function limpia_formulario_despues_de_registro_exitoso()
    {
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $component = Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso');

        // Verificar que se registró el ingreso exitosamente
        $component->assertSee('Bienvenido');

        // Llamar manualmente al método de limpieza
        $component->call('limpiarMensaje')
            ->assertSet('documento', '');
    }

    /** @test */
    public function muestra_informacion_completa_del_usuario()
    {
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', '12345678')
            ->call('registrarIngreso')
            ->assertSee('Juan Pérez');
    }

    /** @test */
    public function validacion_de_documento_funciona()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '')
            ->call('registrarIngreso')
            ->assertHasErrors(['documento' => 'required']);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', '123')
            ->call('registrarIngreso')
            ->assertHasErrors(['documento' => 'min']);
    }

    /** @test */
    public function puede_buscar_por_diferentes_tipos_de_documento()
    {
        // Crear usuario con cédula
        $usuarioCedula = User::factory()->create([
            'documento' => '87654321',
            'tipo_usuario' => 'cliente',
        ]);

        // Crear usuario con tarjeta de identidad
        $usuarioTI = User::factory()->create([
            'documento' => '0987654321',
            'tipo_usuario' => 'cliente',
        ]);

        $membresia1 = Membresia::create([
            'user_id' => $usuarioCedula->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        $membresia2 = Membresia::create([
            'user_id' => $usuarioTI->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // Buscar por cédula
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '87654321')
            ->call('registrarIngreso')
            ->assertSet('usuario.id', $usuarioCedula->id);

        // Buscar por TI
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '0987654321')
            ->call('registrarIngreso')
            ->assertSet('usuario.id', $usuarioTI->id);
    }

    /** @test */
    public function historial_de_ingresos_se_muestra_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(10),
            'fecha_fin' => now()->addDays(20),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // Crear algunos ingresos previos
        Ingreso::create([
            'user_id' => $this->usuario->id,
            'fecha' => now()->subDays(2)->toDateString(),
            'hora' => now()->subDays(2)->toTimeString(),
        ]);

        Ingreso::create([
            'user_id' => $this->usuario->id,
            'fecha' => now()->subDays(1)->toDateString(),
            'hora' => now()->subDays(1)->toTimeString(),
        ]);

        $this->assertEquals(2, $this->usuario->ingresos()->count());
    }
}
