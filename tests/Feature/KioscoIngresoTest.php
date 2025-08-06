<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Membresia;
use App\Models\TipoMembresia;
use App\Models\Ingreso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Filament\User\Pages\RegistrarIngreso;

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
        $response = $this->get('/user/registrar-ingreso');
        $response->assertSuccessful();

        // Probar el componente Livewire
        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->assertSet('usuario', function ($usuario) {
                return $usuario->documento === '12345678';
            })
            ->assertSee('Juan Pérez')
            ->assertSee('Membresía activa');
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

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->call('registrarIngreso')
            ->assertSuccessful();

        // Verificar que se registró el ingreso
        $this->assertDatabaseHas('ingresos', [
            'user_id' => $this->usuario->id,
            'tipo_ingreso' => 'normal',
        ]);

        $ingreso = Ingreso::where('user_id', $this->usuario->id)->first();
        $this->assertNotNull($ingreso);
        $this->assertEquals('normal', $ingreso->tipo_ingreso);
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

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->assertSee('Membresía vencida')
            ->assertSee('No se puede registrar el ingreso');
    }

    /** @test */
    public function impide_ingreso_con_membresia_congelada()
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

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->assertSee('Membresía congelada')
            ->assertSee('No se puede registrar el ingreso');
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

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->set('observaciones', 'Ingreso autorizado por administración')
            ->call('registrarIngresoAdministrativo')
            ->assertSuccessful();

        $this->assertDatabaseHas('ingresos', [
            'user_id' => $this->usuario->id,
            'tipo_ingreso' => 'administrativo',
            'observaciones' => 'Ingreso autorizado por administración',
        ]);
    }

    /** @test */
    public function muestra_error_para_usuario_inexistente()
    {
        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '99999999')
            ->call('buscarUsuario')
            ->assertSee('Usuario no encontrado');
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

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->call('registrarIngreso')
            ->assertSet('documento', '')
            ->assertSet('usuario', null);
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

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->assertSee('Juan Pérez')
            ->assertSee('12345678')
            ->assertSee('Mensual Premium')
            ->assertSee('25 días'); // Días restantes aproximados
    }

    /** @test */
    public function validacion_de_documento_funciona()
    {
        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '')
            ->call('buscarUsuario')
            ->assertHasErrors(['documento' => 'required']);

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '123')
            ->call('buscarUsuario')
            ->assertHasErrors(['documento' => 'min']);
    }

    /** @test */
    public function puede_buscar_por_diferentes_tipos_de_documento()
    {
        // Crear usuario con cédula
        $usuarioCedula = User::factory()->create([
            'documento' => '12345678',
            'tipo_usuario' => 'cliente',
        ]);

        // Crear usuario con tarjeta de identidad
        $usuarioTI = User::factory()->create([
            'documento' => '1234567890',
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
        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->assertSet('usuario.id', $usuarioCedula->id);

        // Buscar por TI
        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '1234567890')
            ->call('buscarUsuario')
            ->assertSet('usuario.id', $usuarioTI->id);
    }

    /** @test */
    public function historial_de_ingresos_se_muestra_correctamente()
    {
        $membresia = Membresia::create([
            'user_id' => $this->usuario->id,
            'tipo_membresia_id' => $this->tipoMembresia->id,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(25),
            'valor_pagado' => 50000,
            'estado' => 'activa',
        ]);

        // Crear algunos ingresos previos
        Ingreso::create([
            'user_id' => $this->usuario->id,
            'fecha_hora_ingreso' => now()->subDays(2),
            'tipo_ingreso' => 'normal',
        ]);

        Ingreso::create([
            'user_id' => $this->usuario->id,
            'fecha_hora_ingreso' => now()->subDay(),
            'tipo_ingreso' => 'normal',
        ]);

        Livewire::test(RegistrarIngreso::class)
            ->set('documento', '12345678')
            ->call('buscarUsuario')
            ->assertSee('Últimos ingresos'); // Verificar que se muestra el historial
    }
}
