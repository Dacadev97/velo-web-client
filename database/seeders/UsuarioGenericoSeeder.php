<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UsuarioGenericoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['documento' => 'kiosko'],
            [
                'nombre' => 'Kiosko de Registro',
                'fecha_nacimiento' => '2000-01-01',
                'telefono' => '0000000000',
                'direccion' => 'Gimnasio Velocce',
                'email' => 'kiosko@velocce.com',
                'password' => Hash::make('kiosko123'),
                'is_admin' => false,
            ]
        );
    }
}
