<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Membresia;
use App\Models\Ingreso;
use App\Models\TipoMembresia;
use App\Models\Configuracion;
use App\Livewire\RegistroKiosko;
use Livewire\Livewire;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RegistroKioskoTest extends TestCase
{
    use RefreshDatabase;

    private User $userConMembresiaActiva;
    private User $userConMembresiaVencida;
    private User $userConMembresiaCongelada;
    private TipoMembresia $tipoMembresia;

    protected function setUp(): void
    {
        parent::setUp();

        // Ejecutar migraciones para crear las tablas necesarias
        $this->artisan('migrate');

        // Configuraciones necesarias para el kiosko
        Configuracion::firstOrCreate(
            ['clave' => 'kiosko_mensaje_bienvenida'],
            [
                'valor' => '¡Hola {nombre}!\n\nBienvenido al Club Velocce\nDisfruta tu entrenamiento',
                'descripcion' => 'Mensaje de bienvenida del kiosko',
                'tipo' => 'text',
            ]
        );

        Configuracion::firstOrCreate(
            ['clave' => 'kiosko_mensaje_membresia_vencida'],
            [
                'valor' => 'Tu membresía venció el {fecha}.\n\nPor favor renueva tu membresía en recepción para continuar disfrutando nuestros servicios.',
                'descripcion' => 'Mensaje de membresía vencida',
                'tipo' => 'text',
            ]
        );

        Configuracion::firstOrCreate(
            ['clave' => 'kiosko_mensaje_usuario_no_encontrado'],
            [
                'valor' => 'No se encontró un usuario registrado con el documento ingresado.\n\nPor favor verifica el número o contacta a recepción.',
                'descripcion' => 'Mensaje de usuario no encontrado',
                'tipo' => 'text',
            ]
        );

        Configuracion::firstOrCreate(
            ['clave' => 'kiosko_mensaje_membresia_reactivada'],
            [
                'valor' => '¡Tu membresía ha sido reactivada automáticamente!\n\n¡Hola {nombre}!\nBienvenido de vuelta al Club Velocce',
                'descripcion' => 'Mensaje de reactivación automática',
                'tipo' => 'text',
            ]
        );

        Configuracion::firstOrCreate(
            ['clave' => 'kiosko_mensaje_sin_membresia'],
            [
                'valor' => 'No tienes una membresía activa.\n\nPor favor acércate a recepción para adquirir tu membresía.',
                'descripcion' => 'Mensaje sin membresía',
                'tipo' => 'text',
            ]
        );

        Configuracion::firstOrCreate(
            ['clave' => 'aforo_maximo'],
            [
                'valor' => '50',
                'descripcion' => 'Aforo máximo del gimnasio',
                'tipo' => 'number',
            ]
        );

        $this->tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual',
            'duracion_dias' => 30,
            'precio' => 100000,
            'permite_congelacion' => true,
            'es_plan_escolar' => false,
        ]);

        $this->createTestUsers();
    }

    /** @test */
    public function permite_ingreso_con_membresia_activa()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', $this->userConMembresiaActiva->documento)
            ->call('registrarIngreso')
            ->assertSet('tipo', 'success')
            ->assertSet('usuario.id', $this->userConMembresiaActiva->id)
            ->assertSee('¡Hola Juan Activo!')
            ->assertSee('Bienvenido al Club Velocce')
            ->assertSee('Disfruta tu entrenamiento');

        // Verificar que se creó el ingreso
        $this->assertDatabaseHas('ingresos', [
            'user_id' => $this->userConMembresiaActiva->id,
            'fecha' => today(),
        ]);
    }

    /** @test */
    public function impide_ingreso_con_membresia_vencida()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', $this->userConMembresiaVencida->documento)
            ->call('registrarIngreso')
            ->assertSet('tipo', 'error')
            ->assertSet('usuario.id', $this->userConMembresiaVencida->id)
            ->assertSee('Tu membresía venció el')
            ->assertSee('Por favor renueva tu membresía en recepción');

        // Verificar que NO se creó el ingreso
        $this->assertDatabaseMissing('ingresos', [
            'user_id' => $this->userConMembresiaVencida->id,
            'fecha' => today(),
        ]);
    }

    /** @test */
    public function reactiva_automaticamente_membresia_congelada()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', $this->userConMembresiaCongelada->documento)
            ->call('registrarIngreso')
            ->assertSet('tipo', 'success')
            ->assertSet('usuario.id', $this->userConMembresiaCongelada->id)
            ->assertSee('¡Tu membresía ha sido reactivada automáticamente!')
            ->assertSee('¡Hola Luis Congelado!')
            ->assertSee('Bienvenido de vuelta al Club Velocce');

        // Verificar que se descongeló la membresía
        $membresia = $this->userConMembresiaCongelada->membresias()->first();
        $this->assertNull($membresia->fresh()->fecha_congelacion);

        // Verificar que se creó el ingreso
        $this->assertDatabaseHas('ingresos', [
            'user_id' => $this->userConMembresiaCongelada->id,
            'fecha' => today(),
        ]);
    }

    /** @test */
    public function muestra_error_para_usuario_inexistente()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '99999999')
            ->call('registrarIngreso')
            ->assertSet('tipo', 'error')
            ->assertSet('usuario', null)
            ->assertSee('No se encontró un usuario registrado con el documento ingresado')
            ->assertSee('Por favor verifica el número o contacta a recepción');
    }

    /** @test */
    public function valida_documento_requerido()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '')
            ->call('registrarIngreso')
            ->assertHasErrors('documento')
            ->assertSee('Por favor ingresa tu número de documento');
    }

    /** @test */
    public function valida_documento_minimo()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '123')
            ->call('registrarIngreso')
            ->assertHasErrors('documento')
            ->assertSee('El documento debe tener al menos 4 caracteres');
    }

    /** @test */
    public function limpia_formulario_despues_de_registro_exitoso()
    {
        $component = Livewire::test(RegistroKiosko::class)
            ->set('documento', $this->userConMembresiaActiva->documento)
            ->call('registrarIngreso');

        // Verificar que se disparó el evento de limpieza
        $component->assertDispatched('auto-limpiar');
    }

    /** @test */
    public function previene_doble_ingreso_mismo_dia()
    {
        // Crear un ingreso existente para hoy
        Ingreso::create([
            'user_id' => $this->userConMembresiaActiva->id,
            'fecha' => today(),
            'hora' => now()->subHour(),
        ]);

        Livewire::test(RegistroKiosko::class)
            ->set('documento', $this->userConMembresiaActiva->documento)
            ->call('registrarIngreso')
            ->assertSet('tipo', 'warning')
            ->assertSee('Ya registraste tu ingreso hoy');

        // Verificar que solo hay un ingreso para hoy
        $this->assertEquals(1, Ingreso::where('user_id', $this->userConMembresiaActiva->id)
            ->whereDate('fecha', today())
            ->count());
    }

    /** @test */
    public function muestra_informacion_completa_del_usuario()
    {
        Livewire::test(RegistroKiosko::class)
            ->set('documento', $this->userConMembresiaActiva->documento)
            ->call('registrarIngreso')
            ->assertSet('usuario.nombre', $this->userConMembresiaActiva->nombre)
            ->assertSet('usuario.documento', $this->userConMembresiaActiva->documento)
            ->assertSee('Membresía: Mensual')
            ->assertSee('Días restantes:');
    }

    /** @test */
    public function permite_busqueda_por_diferentes_tipos_documento()
    {
        // Crear usuarios con diferentes tipos de documento
        $userCedula = User::firstOrCreate(
            ['documento' => '55556666'],
            [
                'nombre' => 'Usuario Cédula',
                'email' => 'cedula@test.com',
                'password' => Hash::make('password'),
                'telefono' => '3001234567',
                'direccion' => 'Test',
                'contacto_emergencia' => 'Test',
                'telefono_emergencia' => '3009876543',
                'fecha_nacimiento' => '1990-01-01',
                'tipo_sangre' => 'O+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]
        );

        $userTarjeta = User::firstOrCreate(
            ['documento' => 'TI87654321'],
            [
                'nombre' => 'Usuario Tarjeta',
                'email' => 'ti@test.com',
                'password' => Hash::make('password'),
                'telefono' => '3001234568',
                'direccion' => 'Test',
                'contacto_emergencia' => 'Test',
                'telefono_emergencia' => '3009876544',
                'fecha_nacimiento' => '1990-01-01',
                'tipo_sangre' => 'O+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]
        );

        // Crear membresías para ambos
        foreach ([$userCedula, $userTarjeta] as $user) {
            Membresia::firstOrCreate(
                ['user_id' => $user->id, 'tipo_membresia_id' => $this->tipoMembresia->id],
                [
                    'fecha_inicio' => now()->subDays(5),
                    'fecha_fin' => now()->addDays(25),
                    'estado' => 'activa',
                    'valor_pagado' => 100000,
                ]
            );
        }

        // Test búsqueda por cédula
        Livewire::test(RegistroKiosko::class)
            ->set('documento', '55556666')
            ->call('registrarIngreso')
            ->assertSet('tipo', 'success')
            ->assertSet('usuario.id', $userCedula->id);

        // Test búsqueda por tarjeta de identidad
        Livewire::test(RegistroKiosko::class)
            ->set('documento', 'TI87654321')
            ->call('registrarIngreso')
            ->assertSet('tipo', 'success')
            ->assertSet('usuario.id', $userTarjeta->id);
    }

    /** @test */
    public function procesa_correctamente_mensajes_con_saltos_linea()
    {
        // Test del método privado usando reflection
        $component = new RegistroKiosko();
        $method = new \ReflectionMethod($component, 'procesarMensaje');
        $method->setAccessible(true);

        $mensaje = 'Línea 1\\nLínea 2\\nLínea 3';
        $resultado = $method->invoke($component, $mensaje);

        $this->assertEquals("Línea 1\nLínea 2\nLínea 3", $resultado);
    }

    /** @test */
    public function maneja_usuario_sin_membresia()
    {
        $userSinMembresia = User::firstOrCreate(
            ['documento' => '11111111'],
            [
                'nombre' => 'Sin Membresía',
                'email' => 'sinmembresia@test.com',
                'password' => Hash::make('password'),
                'telefono' => '3001111111',
                'direccion' => 'Test',
                'contacto_emergencia' => 'Test',
                'telefono_emergencia' => '3009111111',
                'fecha_nacimiento' => '1990-01-01',
                'tipo_sangre' => 'O+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]
        );

        Livewire::test(RegistroKiosko::class)
            ->set('documento', $userSinMembresia->documento)
            ->call('registrarIngreso')
            ->assertSet('tipo', 'error')
            ->assertSee('No tienes una membresía activa');
    }

    /** @test */
    public function component_se_monta_correctamente()
    {
        $component = Livewire::test(RegistroKiosko::class);

        $this->assertEquals('', $component->get('documento'));
        $this->assertEquals('', $component->get('mensaje'));
        $this->assertEquals('', $component->get('tipo'));
        $this->assertNull($component->get('usuario'));
        $this->assertNull($component->get('membresia'));
    }

    /**
     * Crear usuarios de prueba con diferentes estados de membresía
     */
    private function createTestUsers(): void
    {
        // Usuario con membresía activa
        $this->userConMembresiaActiva = User::firstOrCreate(
            ['documento' => '12345678'],
            [
                'nombre' => 'Juan Activo',
                'email' => 'activo@test.com',
                'password' => Hash::make('password'),
                'telefono' => '3001234567',
                'direccion' => 'Calle 123',
                'contacto_emergencia' => 'María Pérez',
                'telefono_emergencia' => '3009876543',
                'fecha_nacimiento' => '1990-01-01',
                'tipo_sangre' => 'O+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]
        );

        Membresia::firstOrCreate(
            ['user_id' => $this->userConMembresiaActiva->id, 'tipo_membresia_id' => $this->tipoMembresia->id],
            [
                'fecha_inicio' => now()->subDays(5),
                'fecha_fin' => now()->addDays(25),
                'estado' => 'activa',
                'valor_pagado' => 100000,
            ]
        );

        // Usuario con membresía vencida
        $this->userConMembresiaVencida = User::firstOrCreate(
            ['documento' => '87654321'],
            [
                'nombre' => 'Pedro Vencido',
                'email' => 'vencido@test.com',
                'password' => Hash::make('password'),
                'telefono' => '3007654321',
                'direccion' => 'Calle 456',
                'contacto_emergencia' => 'Ana López',
                'telefono_emergencia' => '3009876544',
                'fecha_nacimiento' => '1985-05-15',
                'tipo_sangre' => 'A+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]
        );

        Membresia::firstOrCreate(
            ['user_id' => $this->userConMembresiaVencida->id, 'tipo_membresia_id' => $this->tipoMembresia->id],
            [
                'fecha_inicio' => now()->subDays(35),
                'fecha_fin' => now()->subDays(5),
                'estado' => 'activa',
                'valor_pagado' => 100000,
            ]
        );

        // Usuario con membresía congelada
        $this->userConMembresiaCongelada = User::firstOrCreate(
            ['documento' => '11223344'],
            [
                'nombre' => 'Luis Congelado',
                'email' => 'congelado@test.com',
                'password' => Hash::make('password'),
                'telefono' => '3001122334',
                'direccion' => 'Calle 789',
                'contacto_emergencia' => 'Carmen Silva',
                'telefono_emergencia' => '3009876545',
                'fecha_nacimiento' => '1992-08-22',
                'tipo_sangre' => 'B+',
                'is_admin' => false,
                'tipo_usuario' => 'cliente',
            ]
        );

        Membresia::firstOrCreate(
            ['user_id' => $this->userConMembresiaCongelada->id, 'tipo_membresia_id' => $this->tipoMembresia->id],
            [
                'fecha_inicio' => now()->subDays(10),
                'fecha_fin' => now()->addDays(20),
                'estado' => 'activa',
                'valor_pagado' => 100000,
                'fecha_congelacion' => now()->subDays(3),
                'motivo_congelacion' => 'Viaje',
            ]
        );
    }

    /** @test */
    public function permite_ingreso_ocasional_sin_documento()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $component = Livewire::test(\App\Livewire\RegistroKiosko::class);

        // Abrir modal de ingreso ocasional
        $component->call('abrirModalIngresoOcasional');
        $this->assertTrue($component->get('showModalIngresoOcasional'));

        // Registrar ingreso ocasional sin documento
        $component->set('nombreOcasional', 'Juan Pérez');
        $component->set('documentoOcasional', ''); // Sin documento
        $component->set('valorIngresoOcasional', 15000);

        $component->call('registrarIngresoOcasional');

        // Verificar que se creó el usuario y el ingreso
        $this->assertDatabaseHas('users', [
            'nombre' => 'Juan Pérez',
            'tipo_usuario' => 'cliente',
        ]);

        $this->assertDatabaseHas('ingresos', [
            'valor_pagado' => 15000,
            'es_ocasional' => true,
        ]);

        // Verificar que se cerró el modal
        $this->assertFalse($component->get('showModalIngresoOcasional'));
    }

    /** @test */
    public function permite_ingreso_ocasional_con_documento()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $component = Livewire::test(\App\Livewire\RegistroKiosko::class);

        // Abrir modal de ingreso ocasional
        $component->call('abrirModalIngresoOcasional');
        $this->assertTrue($component->get('showModalIngresoOcasional'));

        // Registrar ingreso ocasional con documento
        $component->set('nombreOcasional', 'María García');
        $component->set('documentoOcasional', '99999999'); // Documento único
        $component->set('valorIngresoOcasional', 20000);

        $component->call('registrarIngresoOcasional');

        // Verificar que se creó el usuario y el ingreso
        $this->assertDatabaseHas('users', [
            'nombre' => 'María García',
            'documento' => '99999999',
            'tipo_usuario' => 'cliente',
        ]);

        $this->assertDatabaseHas('ingresos', [
            'valor_pagado' => 20000,
            'es_ocasional' => true,
        ]);

        // Verificar que se cerró el modal
        $this->assertFalse($component->get('showModalIngresoOcasional'));
    }

    /** @test */
    public function vista_kiosko_se_renderiza_correctamente()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $response = $this->get('/kiosko');

        $response->assertStatus(200);
        $response->assertSee('Sistema de Registro de Ingreso');
        $response->assertSee('Registra tu Ingreso');
        $response->assertSee('Ingreso Ocasional');
        $response->assertSee('12345678');

        // Verificar que los elementos responsive están presentes
        $response->assertSee('xs:text-sm');
        $response->assertSee('sm:text-base');
        $response->assertSee('md:text-lg');
        $response->assertSee('lg:text-xl');
        $response->assertSee('xl:text-2xl');

        // Verificar que el formulario tiene las clases responsive
        $response->assertSee('max-w-xs xs:max-w-sm sm:max-w-md md:max-w-lg lg:max-w-xl xl:max-w-2xl');
        $response->assertSee('p-2 xs:p-3 sm:p-4 md:p-6 lg:p-8');
    }

    /** @test */
    public function modal_ingreso_ocasional_es_responsive()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $component = Livewire::test(\App\Livewire\RegistroKiosko::class);

        // Abrir modal
        $component->call('abrirModalIngresoOcasional');

        // Verificar que el modal se abre
        $this->assertTrue($component->get('showModalIngresoOcasional'));

        // Verificar que los campos del modal están presentes
        $component->assertSee('Nombre Completo');
        $component->assertSee('Documento (Opcional)');
        $component->assertSee('Valor a Pagar');
        $component->assertSee('Registrar');
        $component->assertSee('Cancelar');

        // Verificar clases responsive en el modal
        $component->assertSee('max-w-xs xs:max-w-sm sm:max-w-md md:max-w-lg lg:max-w-xl');
        $component->assertSee('p-4 xs:p-5 sm:p-6 md:p-8');
    }
}
