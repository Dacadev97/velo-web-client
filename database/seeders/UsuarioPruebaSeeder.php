<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\TipoMembresia;
use App\Models\Membresia;
use Illuminate\Support\Facades\Hash;

class UsuarioPruebaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear tipo de membresía de prueba
        $tipoMembresia = TipoMembresia::firstOrCreate(
            ['nombre' => 'Mensual'],
            [
                'duracion_dias' => 30,
                'precio' => 50000,
                'permite_congelacion' => true,
                'es_plan_escolar' => false,
            ]
        );

        // Crear usuario de prueba
        $usuario = User::firstOrCreate(
            ['documento' => '12345678'],
            [
                'nombre' => 'Juan Pérez',
                'fecha_nacimiento' => '1990-05-15',
                'telefono' => '3001234567',
                'direccion' => 'Calle 123 #45-67',
                'email' => 'juan@example.com',
                'password' => Hash::make('123456'),
                'is_admin' => false,
            ]
        );

        // Crear membresía activa para el usuario
        Membresia::firstOrCreate(
            [
                'user_id' => $usuario->id,
                'tipo_membresia_id' => $tipoMembresia->id,
            ],
            [
                'fecha_inicio' => now()->subDays(5),
                'fecha_fin' => now()->addDays(25),
                'estado' => 'activa',
                'valor_pagado' => $tipoMembresia->precio,
            ]
        );
    }
}
