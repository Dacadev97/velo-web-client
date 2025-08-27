<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\GrupoFamiliar;
use App\Models\Convenio;
use App\Models\TipoMembresia;
use App\Models\Membresia;
use App\Models\ValoracionFisica;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    protected $grupoFamiliar;
    protected $convenio;
    protected $tipoMembresia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grupoFamiliar = GrupoFamiliar::create([
            'nombre' => 'Familia Pérez',
            'usuario_principal_id' => null, // Se asignará después
            'descuento' => 10,
            'descripcion' => 'Grupo familiar de prueba',
        ]);

        $this->convenio = Convenio::create([
            'nombre' => 'Convenio Empresa',
            'empresa' => 'Empresa ABC',
            'descuento' => 15,
            'vigencia_inicio' => now()->subMonth(),
            'vigencia_fin' => now()->addYear(),
            'activo' => true,
        ]);

        $this->tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual',
            'duracion_dias' => 30,
            'precio' => 50000,
        ]);
    }

    /** @test */
    public function user_can_be_created_with_hashed_password()
    {
        $userData = [
            'nombre' => 'Test User',
            'documento' => '123456789',
            'email' => 'test@example.com',
            'password' => 'password123',
            'telefono' => '3001234567',
            'direccion' => 'Calle Falsa 123',
            'contacto_emergencia' => 'Jane Doe',
            'telefono_emergencia' => '3001234567',
            'fecha_nacimiento' => '1990-01-01',
            'tipo_sangre' => 'O+',
            'is_admin' => false,
        ];

        $user = User::create($userData);

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertEquals('cliente', $user->tipo_usuario);
        $this->assertFalse($user->is_admin);
        $this->assertDatabaseHas('users', ['documento' => '123456789']);
    }

    /** @test */
    public function admin_user_can_be_created()
    {
        $adminData = [
            'nombre' => 'Admin User',
            'documento' => '987654321',
            'email' => 'admin@example.com',
            'password' => 'adminpassword',
            'telefono' => '3009876543',
            'is_admin' => true,
            'direccion' => 'Calle Admin 456',
            'contacto_emergencia' => 'John Admin',
            'telefono_emergencia' => '3009876543',
            'fecha_nacimiento' => '1985-05-05',
            'tipo_sangre' => 'A+',
        ];

        $admin = User::create($adminData);

        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);
        $this->assertEquals('administrador', $admin->tipo_usuario);
    }

    /** @test */
    public function user_has_correct_casts()
    {
        $user = User::create([
            'nombre' => 'Casted User',
            'documento' => '111222333',
            'email' => 'casted@example.com',
            'password' => 'password',
            'telefono' => '3001112223',
            'fecha_nacimiento' => '1995-11-20',
            'is_admin' => 1,
            'direccion' => 'Test',
            'contacto_emergencia' => 'Test',
            'telefono_emergencia' => '3001234567',
        ]);

        $this->assertInstanceOf(\Carbon\Carbon::class, $user->fecha_nacimiento);
        $this->assertEquals('1995-11-20', $user->fecha_nacimiento->format('Y-m-d'));
        $this->assertTrue(is_bool($user->is_admin));
        $this->assertTrue($user->is_admin);
    }

    /** @test */
    public function user_can_have_memberships()
    {
        $user = User::create([
            'nombre' => 'User Test',
            'documento' => '333333333',
            'email' => 'test@test.com',
            'password' => 'password',
            'telefono' => '3003333333',
            'direccion' => 'Test',
            'contacto_emergencia' => 'Test',
            'telefono_emergencia' => '3003333333',
            'fecha_nacimiento' => '1990-01-01',
            'tipo_sangre' => 'O+',
        ]);

        $tipoMembresia = TipoMembresia::create([
            'nombre' => 'Mensual',
            'duracion_dias' => 30,
            'precio' => 100000,
        ]);

        // Crear membresías directamente
        Membresia::create([
            'user_id' => $user->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addDays(30),
            'estado' => 'activa',
            'valor_pagado' => 100000,
        ]);

        Membresia::create([
            'user_id' => $user->id,
            'tipo_membresia_id' => $tipoMembresia->id,
            'fecha_inicio' => now()->subDays(60),
            'fecha_fin' => now()->subDays(30),
            'estado' => 'vencida',
            'valor_pagado' => 100000,
        ]);

        $this->assertCount(2, $user->membresias);
        $this->assertInstanceOf(Membresia::class, $user->membresias->first());
    }

    /** @test */
    public function user_can_have_family_group()
    {
        $user = User::create([
            'nombre' => 'User Test',
            'documento' => '444444444',
            'email' => 'test@test.com',
            'password' => 'password',
            'telefono' => '3004444444',
            'direccion' => 'Test',
            'contacto_emergencia' => 'Test',
            'telefono_emergencia' => '3004444444',
            'fecha_nacimiento' => '1990-01-01',
            'tipo_sangre' => 'O+',
            'grupo_familiar_id' => $this->grupoFamiliar->id,
        ]);

        $this->assertNotNull($user->grupoFamiliar);
        $this->assertEquals('Familia Pérez', $user->grupoFamiliar->nombre);
    }

    /** @test */
    public function modelo_user_tiene_estructura_correcta()
    {
        $user = new User();

        // Verificar que los campos fillable están definidos
        $fillable = $user->getFillable();
        $expectedFields = [
            'nombre',
            'documento',
            'fecha_nacimiento',
            'telefono',
            'direccion',
            'email',
            'tipo_sangre',
            'contacto_emergencia',
            'telefono_emergencia',
            'password',
            'is_admin',
            'tipo_usuario',
            'grupo_familiar_id',
            'convenio_id'
        ];

        foreach ($expectedFields as $field) {
            $this->assertContains($field, $fillable, "Campo {$field} debería estar en fillable");
        }

        // Verificar que los campos hidden están definidos
        $hidden = $user->getHidden();
        $this->assertContains('password', $hidden);
        $this->assertContains('remember_token', $hidden);
    }

    /** @test */
    public function modelo_user_implementa_filament_user_interface()
    {
        $user = new User();

        // Verificar que implementa la interfaz de Filament
        $this->assertInstanceOf(\Filament\Models\Contracts\FilamentUser::class, $user);

        // Verificar que tiene el método requerido
        $this->assertTrue(method_exists($user, 'canAccessPanel'));
    }

    /** @test */
    public function documento_y_email_son_unicos()
    {
        User::create([
            'nombre' => 'Unique User',
            'documento' => '12345',
            'email' => 'unique@example.com',
            'password' => 'password',
            'telefono' => '3001234567',
            'direccion' => 'Test',
            'contacto_emergencia' => 'Test',
            'telefono_emergencia' => '3001234567',
            'fecha_nacimiento' => '1990-01-01',
            'tipo_sangre' => 'O+',
        ]);

        // Intentar crear otro con el mismo documento
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::create([
            'nombre' => 'Duplicate User',
            'documento' => '12345',
            'email' => 'another@example.com',
            'password' => 'password',
            'telefono' => '3001234568',
            'direccion' => 'Test',
            'contacto_emergencia' => 'Test',
            'telefono_emergencia' => '3001234568',
            'fecha_nacimiento' => '1990-01-01',
            'tipo_sangre' => 'O+',
        ]);
    }
}
