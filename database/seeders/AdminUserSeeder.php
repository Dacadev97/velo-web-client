<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Garantizar que el usuario admin exista y tenga credenciales válidas en producción
        User::updateOrCreate(
            ['email' => 'admin@velocce.com'],
            [
                'documento' => 'admin',
                'nombre' => 'Administrador',
                'fecha_nacimiento' => '1990-01-01',
                'telefono' => '3001234567',
                'direccion' => 'Dirección del gimnasio',
                'email_verified_at' => now(),
                'password' => Hash::make('admin123'),
                'is_admin' => true,
                'tipo_usuario' => 'administrador',
            ]
        );
    }
}
