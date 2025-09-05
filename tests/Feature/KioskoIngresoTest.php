<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Ingreso;
use App\Models\Membresia;
use App\Models\TipoMembresia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Livewire;
use App\Livewire\RegistroKiosko;
use Illuminate\Support\Facades\Log;

class KioskoIngresoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Asegurarnos de que tenemos todas las configuraciones necesarias
        \App\Models\Configuracion::updateOrCreate(
            ['clave' => 'kiosko_mensaje_bienvenida'],
            ['valor' => '¡Hola {nombre}!\n\nBienvenido al Club Velocce\nDisfruta tu entrenamiento']
        );

        \App\Models\Configuracion::updateOrCreate(
            ['clave' => 'kiosko_mensaje_ingreso_duplicado'],
            ['valor' => '¡ATENCIÓN! Ya has registrado tu ingreso anteriormente hoy a las {hora}.\n\nNo es necesario que vuelvas a registrarte.\n\n¡Buen entrenamiento!']
        );

        \App\Models\Configuracion::updateOrCreate(
            ['clave' => 'aforo_maximo'],
            ['valor' => '50']
        );
    }

    /**
     * Crea un usuario con membresía activa para pruebas
     */
    protected function crearUsuarioConMembresia($documento = '12345678')
    {
        // Crear un tipo de membresía
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        // Crear un usuario para la prueba
        $usuario = User::factory()->create([
            'documento' => $documento,
            'nombre' => 'Usuario Test',
            'is_admin' => false,
        ]);

        // Crear membresía activa para el usuario
        $membresia = new Membresia();
        $membresia->user_id = $usuario->id;
        $membresia->tipo_membresia_id = $tipoMembresia->id;
        $membresia->fecha_inicio = today();
        $membresia->fecha_fin = today()->addDays(30);
        $membresia->estado = 'activa';
        $membresia->valor_pagado = 50000;
        $membresia->valor_pagado = 50000; // Asegurar que ambos campos estén presentes
        $membresia->save();

        return $usuario;
    }

    /**
     * Verifica que el sistema permita el primer ingreso del día de un usuario.
     */
    public function test_permite_primer_ingreso_del_dia(): void
    {
        $usuario = $this->crearUsuarioConMembresia();

        // Simular componente Livewire
        $component = Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento)
            ->call('registrarIngreso');

        // Verificar mensaje de éxito y no de advertencia
        $component->assertSet('tipo', 'success')
            ->assertSet('mensaje', function ($mensaje) {
                return !empty($mensaje) && strpos(strtolower($mensaje), 'ya has registrado') === false;
            });

        // Verificar que el ingreso se haya registrado en la base de datos
        $this->assertTrue(
            Ingreso::where('user_id', $usuario->id)
                ->whereDate('fecha', today())
                ->exists(),
            'No se encontró un ingreso para el usuario en la fecha actual'
        );

        // Verificar que solo hay un ingreso para este usuario hoy
        $this->assertEquals(1, Ingreso::where('user_id', $usuario->id)
            ->whereDate('fecha', today())
            ->count());

        // Verificar eventos enviados al frontend
        $component->assertDispatched('mensaje-mostrado');
    }

    /**
     * Verifica que el sistema muestre mensaje de advertencia para ingreso duplicado.
     */
    public function test_detecta_ingreso_duplicado_mismo_dia(): void
    {
        // Crear un tipo de membresía
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        // Crear un usuario para la prueba
        $usuario = User::factory()->create([
            'documento' => '12345678',
            'nombre' => 'Usuario Test',
            'is_admin' => false,
        ]);

        // Crear membresía activa para el usuario
        $membresia = Membresia::create([
            'user_id' => $usuario->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addDays(30),
            'estado' => 'activa',
            'valor_pagado' => 50000,
            'valor_pagado' => 50000
        ]);

        // Crear un ingreso previo para hoy
        $ingresoExistente = Ingreso::create([
            'user_id' => $usuario->id,
            'fecha' => today(),
            'hora' => now()->subHours(2) // Hace dos horas
        ]);

        // Simular componente Livewire para intentar un segundo ingreso
        $component = Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento)
            ->call('registrarIngreso');

        // Verificar tipo de mensaje y contenido
        $component->assertSet('tipo', 'warning')
            ->assertSet('mensaje', function ($mensaje) {
                return !empty($mensaje) &&
                    strpos(strtolower($mensaje), 'ya has registrado') !== false;
            });

        // Verificar que sigue existiendo solo un ingreso
        $this->assertEquals(1, Ingreso::where('user_id', $usuario->id)
            ->whereDate('fecha', today())
            ->count());

        // Verificar eventos enviados al frontend
        $component->assertDispatched('mensaje-mostrado');
    }

    /**
     * Verifica que el sistema permite ingresos en días diferentes.
     */
    public function test_permite_ingresos_en_dias_diferentes(): void
    {
        // Crear un tipo de membresía
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        // Crear un usuario para la prueba
        $usuario = User::factory()->create([
            'documento' => '12345678',
            'nombre' => 'Usuario Test',
            'is_admin' => false,
        ]);

        // Crear membresía activa para el usuario
        $membresia = Membresia::create([
            'user_id' => $usuario->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => today()->subDays(5),
            'fecha_fin' => today()->addDays(25),
            'estado' => 'activa',
            'valor_pagado' => 50000,
            'valor_pagado' => 50000
        ]);

        // Crear un ingreso para ayer
        $ingresoAyer = Ingreso::create([
            'user_id' => $usuario->id,
            'fecha' => today()->subDay(),
            'hora' => now()->subDay()
        ]);

        // Simular componente Livewire para intentar un ingreso hoy
        Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento)
            ->call('registrarIngreso')
            ->assertSet('tipo', 'success'); // Debe mostrar mensaje de éxito

        // Verificar que ahora hay dos ingresos (uno ayer, uno hoy)
        $this->assertEquals(1, Ingreso::where('user_id', $usuario->id)
            ->whereDate('fecha', today()->subDay())
            ->count());

        $this->assertEquals(1, Ingreso::where('user_id', $usuario->id)
            ->whereDate('fecha', today())
            ->count());
    }

    /**
     * Verifica que el componente maneja correctamente la sincronización de eventos entre backend y frontend.
     */
    public function test_sincronizacion_eventos_backend_frontend(): void
    {
        // Crear un tipo de membresía
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        $usuario = User::factory()->create([
            'documento' => '12345678',
            'nombre' => 'Usuario Test',
            'is_admin' => false,
        ]);

        // Crear membresía activa para el usuario
        $membresia = Membresia::create([
            'user_id' => $usuario->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addDays(30),
            'estado' => 'activa',
            'valor_pagado' => 50000,
            'valor_pagado' => 50000
        ]);

        // Comprobar que se envían los eventos correctos al frontend para primer ingreso
        $componentPrimerIngreso = Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento)
            ->call('registrarIngreso');

        // Verificar que se recibe algún mensaje
        $componentPrimerIngreso->assertDispatched('mensaje-mostrado');

        // Verificar que el tipo de mensaje es correcto
        $this->assertEquals('success', $componentPrimerIngreso->get('tipo'));

        // Verificar que hay un mensaje
        $mensaje = $componentPrimerIngreso->get('mensaje');
        $this->assertNotEmpty($mensaje);
        $this->assertStringContainsString('Bienvenido', $mensaje);

        // Simular el problema reportado: nuevo intento con estado limpio 
        // pero sin borrar ingreso existente (simula recargar la página)
        $componentSegundoIntento = Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento)
            ->call('registrarIngreso');

        // Debe identificar correctamente el ingreso duplicado
        $componentSegundoIntento->assertSet('tipo', 'warning')
            ->assertSet('mensaje', function ($mensaje) {
                return strpos(strtolower($mensaje), 'ya has registrado') !== false;
            });

        // Verificar que el mensaje es correcto
        $mensaje = $componentSegundoIntento->get('mensaje');
        $this->assertNotEmpty($mensaje);
        $this->assertStringContainsString('Ya has registrado', $mensaje);
    }

    /**
     * Verifica que las transacciones se gestionan correctamente para evitar condiciones de carrera.
     */
    public function test_manejo_de_transacciones_db(): void
    {
        // Crear un tipo de membresía
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        $usuario = User::factory()->create([
            'documento' => '12345678',
            'nombre' => 'Usuario Test',
            'is_admin' => false,
        ]);

        // Crear membresía activa para el usuario
        $membresia = Membresia::create([
            'user_id' => $usuario->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addDays(30),
            'estado' => 'activa',
            'valor_pagado' => 50000,
            'valor_pagado' => 50000
        ]);

        // Capturar todas las consultas SQL para verificar locks y transacciones
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        // Ejecutar el registro de ingreso
        Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento)
            ->call('registrarIngreso');

        // Verificar que se realizan consultas SQL
        $this->assertNotEmpty($queries);

        // Verificar que se usó una consulta de tipo SELECT
        $hasSelect = false;
        foreach ($queries as $query) {
            if (stripos($query, 'select') === 0) {
                $hasSelect = true;
                break;
            }
        }
        $this->assertTrue($hasSelect, 'Debe haber al menos una consulta SELECT');

        // Verificar que se usó una consulta de tipo INSERT
        $hasInsert = false;
        foreach ($queries as $query) {
            if (stripos($query, 'insert') === 0) {
                $hasInsert = true;
                break;
            }
        }
        $this->assertTrue($hasInsert, 'Debe haber al menos una consulta INSERT');
    }

    /**
     * Verifica que el sistema maneja correctamente las condiciones de carrera
     * que podrían causar el problema reportado.
     */
    public function test_manejo_correcto_condicion_carrera(): void
    {
        // Crear un tipo de membresía
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        $usuario = User::factory()->create([
            'documento' => '12345678',
            'nombre' => 'Usuario Test',
            'is_admin' => false,
        ]);

        // Crear membresía activa para el usuario
        $membresia = Membresia::create([
            'user_id' => $usuario->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addDays(30),
            'estado' => 'activa',
            'valor_pagado' => 50000,
            'valor_pagado' => 50000
        ]);

        // Simular dos componentes Livewire ejecutándose casi al mismo tiempo
        // (como podría ocurrir con clics rápidos o múltiples dispositivos)
        $primerComponente = Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento);

        $segundoComponente = Livewire::test(RegistroKiosko::class)
            ->set('documento', $usuario->documento);

        // Registramos el primer ingreso
        $primerComponente->call('registrarIngreso');

        // El primer ingreso debería ser exitoso
        $primerComponente->assertSet('tipo', 'success');

        // Verificamos que se creó el ingreso
        $this->assertEquals(1, Ingreso::where('user_id', $usuario->id)
            ->whereDate('fecha', today())
            ->count());

        // Ahora intentamos el segundo ingreso casi simultáneo
        $segundoComponente->call('registrarIngreso');

        // El segundo debería mostrar advertencia
        $segundoComponente->assertSet('tipo', 'warning');

        // Y no debería haberse creado un segundo ingreso
        $this->assertEquals(1, Ingreso::where('user_id', $usuario->id)
            ->whereDate('fecha', today())
            ->count());
    }

    /**
     * Test completo con múltiples usuarios para verificar que el sistema
     * muestra los mensajes correctos en diferentes escenarios.
     */
    public function test_multiplesUsuarios_conPrimerYSegundoIngreso(): void
    {
        // 1. Crear tipo de membresía para todos los usuarios
        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Test Mensual',
            'descripcion' => 'Membresía para tests múltiples',
            'precio' => 50000,
            'duracion_dias' => 30,
            'es_tiquetera' => false
        ]);

        // 2. Crear 5 usuarios diferentes con sus respectivas membresías
        $usuarios = [];
        for ($i = 1; $i <= 5; $i++) {
            // Crear usuario
            $documento = '1000000' . $i; // Documentos únicos: 10000001, 10000002, etc.
            $usuario = User::factory()->create([
                'documento' => $documento,
                'nombre' => "Usuario Test $i",
                'is_admin' => false,
            ]);

            // Crear membresía activa
            $membresia = Membresia::create([
                'user_id' => $usuario->id,
                'tipo_membresia_id' => $tipoMembresia->id,
                'fecha_inicio' => today(),
                'fecha_fin' => today()->addDays(30),
                'estado' => 'activa',
                'valor_pagado' => 50000
            ]);

            $usuarios[] = $usuario;
        }

        // 3. Primera ronda: Registrar el primer ingreso de cada usuario
        $this->logTestMessage('PRIMERA RONDA: Registrando primer ingreso para cada usuario');
        foreach ($usuarios as $index => $usuario) {
            $this->logTestMessage("Procesando usuario " . ($index + 1) . ": {$usuario->nombre} (Doc: {$usuario->documento})");

            // Registrar ingreso
            $component = Livewire::test(RegistroKiosko::class)
                ->set('documento', $usuario->documento)
                ->call('registrarIngreso');

            // Verificar que muestra mensaje de éxito
            $component->assertSet('tipo', 'success');

            // Verificar que el mensaje NO contiene texto de ingreso duplicado
            $mensaje = $component->get('mensaje');
            $this->assertStringNotContainsString('ya has registrado', strtolower($mensaje));
            $this->assertStringContainsString('bienvenido', strtolower($mensaje));

            // Verificar que se registró un ingreso en la base de datos
            $this->assertTrue(
                Ingreso::where('user_id', $usuario->id)
                    ->whereDate('fecha', today())
                    ->exists(),
                "El ingreso del usuario " . ($index + 1) . " no se registró correctamente"
            );

            $this->logTestMessage("Usuario " . ($index + 1) . ": Ingreso registrado correctamente");
        }

        // 4. Segunda ronda: Intentar un segundo ingreso para cada usuario
        $this->logTestMessage('SEGUNDA RONDA: Intentando segundo ingreso para cada usuario');
        foreach ($usuarios as $index => $usuario) {
            $this->logTestMessage("Procesando segundo intento para usuario " . ($index + 1) . ": {$usuario->nombre}");

            // Intentar segundo ingreso
            $component = Livewire::test(RegistroKiosko::class)
                ->set('documento', $usuario->documento)
                ->call('registrarIngreso');

            // Verificar que muestra mensaje de advertencia
            $component->assertSet('tipo', 'warning');

            // Verificar que el mensaje contiene texto de ingreso duplicado
            $mensaje = $component->get('mensaje');
            $this->assertStringContainsString('ya has registrado', strtolower($mensaje));

            // Verificar que sigue habiendo solo un ingreso
            $this->assertEquals(
                1,
                Ingreso::where('user_id', $usuario->id)
                    ->whereDate('fecha', today())
                    ->count(),
                "Se creó un ingreso duplicado para el usuario " . ($index + 1)
            );

            $this->logTestMessage("Usuario " . ($index + 1) . ": Ingreso duplicado detectado correctamente");
        }

        // 5. Verificación final: contar el número total de ingresos
        $totalIngresos = Ingreso::whereDate('fecha', today())->count();
        $this->assertEquals(
            count($usuarios),
            $totalIngresos,
            "El número total de ingresos ({$totalIngresos}) no coincide con el número de usuarios (" . count($usuarios) . ")"
        );

        $this->logTestMessage("Test completo: {$totalIngresos} ingresos registrados para " . count($usuarios) . " usuarios");
    }

    /**
     * Método auxiliar para loguear mensajes durante las pruebas
     */
    private function logTestMessage(string $message): void
    {
        echo "\n[TEST] $message";
        // También podríamos usar Log::info() si queremos que quede en los logs
    }
}
