<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Membresia;
use App\Models\Ingreso;
use App\Models\TipoMembresia;
use App\Models\Convenio;
use App\Models\GrupoFamiliar;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class DashboardTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🚀 Creando datos de prueba para el dashboard...');

        // Crear usuarios de prueba
        $usuarios = $this->crearUsuarios();
        $this->command->info('✅ Usuarios creados: ' . count($usuarios));

        // Crear membresías con diferentes fechas
        $membresias = $this->crearMembresias($usuarios);
        $this->command->info('✅ Membresías creadas: ' . count($membresias));

        // Crear ingresos con patrones realistas
        $ingresos = $this->crearIngresos($usuarios);
        $this->command->info('✅ Ingresos creados: ' . count($ingresos));

        $this->command->info('🎉 Dashboard test data creado exitosamente!');
    }

    private function crearUsuarios(): array
    {
        $convenios = Convenio::all();
        $gruposFamiliares = GrupoFamiliar::all();

        $usuarios = [
            [
                'nombre' => 'Ana María González',
                'documento' => '12345678',
                'email' => 'ana.gonzalez@email.com',
                'telefono' => '3001234567',
                'direccion' => 'Calle 123 #45-67',
                'fecha_nacimiento' => '1990-05-15',
                'tipo_sangre' => 'O+',
                'contacto_emergencia' => 'Pedro González',
                'telefono_emergencia' => '3009876543',
                'convenio_id' => $convenios->first()?->id,
            ],
            [
                'nombre' => 'Carlos Rodríguez',
                'documento' => '23456789',
                'email' => 'carlos.rodriguez@email.com',
                'telefono' => '3012345678',
                'direccion' => 'Carrera 45 #12-34',
                'fecha_nacimiento' => '1985-12-20',
                'tipo_sangre' => 'A+',
                'contacto_emergencia' => 'María Rodríguez',
                'telefono_emergencia' => '3019876543',
                'grupo_familiar_id' => $gruposFamiliares->first()?->id,
            ],
            [
                'nombre' => 'Diana López',
                'documento' => '34567890',
                'email' => 'diana.lopez@email.com',
                'telefono' => '3023456789',
                'direccion' => 'Avenida 68 #23-45',
                'fecha_nacimiento' => '1992-08-10',
                'tipo_sangre' => 'B+',
                'contacto_emergencia' => 'Luis López',
                'telefono_emergencia' => '3029876543',
            ],
            [
                'nombre' => 'Eduardo Martínez',
                'documento' => '45678901',
                'email' => 'eduardo.martinez@email.com',
                'telefono' => '3034567890',
                'direccion' => 'Calle 85 #34-56',
                'fecha_nacimiento' => '1988-03-25',
                'tipo_sangre' => 'AB+',
                'contacto_emergencia' => 'Rosa Martínez',
                'telefono_emergencia' => '3039876543',
                'convenio_id' => $convenios->skip(1)->first()?->id,
            ],
            [
                'nombre' => 'Fernanda Silva',
                'documento' => '56789012',
                'email' => 'fernanda.silva@email.com',
                'telefono' => '3045678901',
                'direccion' => 'Transversal 15 #67-89',
                'fecha_nacimiento' => '1995-11-05',
                'tipo_sangre' => 'O-',
                'contacto_emergencia' => 'Ana Silva',
                'telefono_emergencia' => '3049876543',
            ],
            [
                'nombre' => 'Gabriel Torres',
                'documento' => '67890123',
                'email' => 'gabriel.torres@email.com',
                'telefono' => '3056789012',
                'direccion' => 'Carrera 30 #78-90',
                'fecha_nacimiento' => '1987-07-18',
                'tipo_sangre' => 'A-',
                'contacto_emergencia' => 'Carmen Torres',
                'telefono_emergencia' => '3059876543',
                'grupo_familiar_id' => $gruposFamiliares->skip(1)->first()?->id,
            ],
            [
                'nombre' => 'Helena Vargas',
                'documento' => '78901234',
                'email' => 'helena.vargas@email.com',
                'telefono' => '3067890123',
                'direccion' => 'Diagonal 40 #12-34',
                'fecha_nacimiento' => '1993-09-30',
                'tipo_sangre' => 'B-',
                'contacto_emergencia' => 'Roberto Vargas',
                'telefono_emergencia' => '3069876543',
            ],
            [
                'nombre' => 'Iván Herrera',
                'documento' => '89012345',
                'email' => 'ivan.herrera@email.com',
                'telefono' => '3078901234',
                'direccion' => 'Autopista Norte #56-78',
                'fecha_nacimiento' => '1991-01-12',
                'tipo_sangre' => 'AB-',
                'contacto_emergencia' => 'Elena Herrera',
                'telefono_emergencia' => '3079876543',
            ],
        ];

        $usuariosCreados = [];
        foreach ($usuarios as $userData) {
            $usuario = User::firstOrCreate(
                ['documento' => $userData['documento']],
                array_merge($userData, [
                    'password' => Hash::make('password'),
                    'is_admin' => false,
                    'tipo_usuario' => 'cliente',
                ])
            );
            $usuariosCreados[] = $usuario;
        }

        return $usuariosCreados;
    }

    private function crearMembresias(array $usuarios): array
    {
        $tiposMembresia = TipoMembresia::all();
        $membresias = [];

        foreach ($usuarios as $index => $usuario) {
            $tipo = $tiposMembresia->random();

            // Crear membresías con diferentes estados y fechas
            if ($index < 5) {
                // Membresías activas
                $fechaInicio = now()->subDays(rand(5, 25));
                $fechaFin = $fechaInicio->copy()->addDays($tipo->duracion_dias);
                $valorPagado = $tipo->precio - ($usuario->convenio_id ? ($tipo->precio * 0.15) : 0);
            } elseif ($index == 5) {
                // Membresía próxima a vencer
                $fechaInicio = now()->subDays(25);
                $fechaFin = now()->addDays(3);
                $valorPagado = $tipo->precio;
            } elseif ($index == 6) {
                // Membresía que vence mañana
                $fechaInicio = now()->subDays(29);
                $fechaFin = now()->addDay();
                $valorPagado = $tipo->precio;
            } else {
                // Membresía vencida (para calcular retención)
                $fechaInicio = now()->subDays(60);
                $fechaFin = now()->subDays(10);
                $valorPagado = $tipo->precio;
            }

            $membresia = Membresia::create([
                'user_id' => $usuario->id,
                'tipo_membresia_id' => $tipo->id,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'estado' => 'activa',
                'valor_pagado' => $valorPagado,
                'grupo_familiar_id' => $usuario->grupo_familiar_id,
                'convenio_id' => $usuario->convenio_id,
            ]);

            $membresias[] = $membresia;

            // Crear membresías adicionales del mes para revenue
            if ($index < 3) {
                $tipoExtra = $tiposMembresia->random();
                $membresiaExtra = Membresia::create([
                    'user_id' => $usuario->id,
                    'tipo_membresia_id' => $tipoExtra->id,
                    'fecha_inicio' => now()->startOfMonth()->addDays(rand(1, 15)),
                    'fecha_fin' => now()->startOfMonth()->addDays(rand(1, 15) + $tipoExtra->duracion_dias),
                    'estado' => 'activa',
                    'valor_pagado' => $tipoExtra->precio,
                    'created_at' => now()->startOfMonth()->addDays(rand(1, 15)),
                ]);
                $membresias[] = $membresiaExtra;
            }
        }

        // Crear algunas membresías del mes anterior para comparación de revenue
        for ($i = 0; $i < 2; $i++) {
            $usuario = $usuarios[rand(0, count($usuarios) - 1)];
            $tipo = $tiposMembresia->random();
            $fechaCreacion = now()->subMonth()->addDays(rand(1, 25));

            $membresia = Membresia::create([
                'user_id' => $usuario->id,
                'tipo_membresia_id' => $tipo->id,
                'fecha_inicio' => $fechaCreacion,
                'fecha_fin' => $fechaCreacion->copy()->addDays($tipo->duracion_dias),
                'estado' => 'activa',
                'valor_pagado' => $tipo->precio,
                'created_at' => $fechaCreacion,
                'updated_at' => $fechaCreacion,
            ]);
            $membresias[] = $membresia;
        }

        return $membresias;
    }

    private function crearIngresos(array $usuarios): array
    {
        $ingresos = [];

        // Crear ingresos de hoy (evitando duplicados)
        $usuariosHoy = array_slice($usuarios, 0, 4);
        foreach ($usuariosHoy as $usuario) {
            $ingreso = Ingreso::firstOrCreate(
                [
                    'user_id' => $usuario->id,
                    'fecha' => today(),
                ],
                [
                    'hora' => now()->setTime(rand(6, 21), rand(0, 59)),
                ]
            );
            $ingresos[] = $ingreso;
        }

        // Crear ingresos de esta semana con patrón realista
        $horasPico = [7, 8, 18, 19, 20]; // Horas más frecuentes
        $inicioSemana = now()->startOfWeek();

        for ($dia = 0; $dia < 7; $dia++) {
            $fecha = $inicioSemana->copy()->addDays($dia);
            if ($fecha->lte(now())) {
                $ingresosDelDia = rand(3, 8);

                $usuariosUsados = [];
                for ($i = 0; $i < $ingresosDelDia; $i++) {
                    // Evitar que el mismo usuario tenga múltiples ingresos el mismo día
                    do {
                        $usuario = $usuarios[rand(0, count($usuarios) - 1)];
                    } while (in_array($usuario->id, $usuariosUsados));

                    $usuariosUsados[] = $usuario->id;

                    // 60% de probabilidad de que sea en hora pico
                    if (rand(1, 100) <= 60) {
                        $hora = $horasPico[array_rand($horasPico)];
                    } else {
                        $hora = rand(6, 21);
                    }

                    $ingreso = Ingreso::firstOrCreate(
                        [
                            'user_id' => $usuario->id,
                            'fecha' => $fecha->toDateString(),
                        ],
                        [
                            'hora' => $fecha->copy()->setTime($hora, rand(0, 59)),
                        ]
                    );
                    $ingresos[] = $ingreso;
                }
            }
        }

        // Crear ingresos de la semana anterior para comparación
        $inicioSemanaAnterior = now()->subWeek()->startOfWeek();

        for ($dia = 0; $dia < 7; $dia++) {
            $fecha = $inicioSemanaAnterior->copy()->addDays($dia);
            $ingresosDelDia = rand(2, 6); // Menos que esta semana para mostrar tendencia positiva

            $usuariosUsados = [];
            for ($i = 0; $i < $ingresosDelDia; $i++) {
                do {
                    $usuario = $usuarios[rand(0, count($usuarios) - 1)];
                } while (in_array($usuario->id, $usuariosUsados));

                $usuariosUsados[] = $usuario->id;
                $hora = rand(6, 21);

                $ingreso = Ingreso::firstOrCreate(
                    [
                        'user_id' => $usuario->id,
                        'fecha' => $fecha->toDateString(),
                    ],
                    [
                        'hora' => $fecha->copy()->setTime($hora, rand(0, 59)),
                    ]
                );
                $ingresos[] = $ingreso;
            }
        }

        // Crear algunos ingresos de hace más de 7 días para detectar inactivos
        $hace10Dias = now()->subDays(10);
        $usuariosUsados = [];
        for ($i = 0; $i < 3; $i++) {
            do {
                $usuario = $usuarios[rand(0, count($usuarios) - 1)];
            } while (in_array($usuario->id, $usuariosUsados));

            $usuariosUsados[] = $usuario->id;

            $ingreso = Ingreso::firstOrCreate(
                [
                    'user_id' => $usuario->id,
                    'fecha' => $hace10Dias->toDateString(),
                ],
                [
                    'hora' => $hace10Dias->copy()->setTime(rand(6, 21), rand(0, 59)),
                ]
            );
            $ingresos[] = $ingreso;
        }

        return $ingresos;
    }
}
