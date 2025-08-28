<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TipoMembresia;
use App\Models\Convenio;
use App\Models\GrupoFamiliar;
use App\Models\Configuracion;

class DatosEjemploSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tipos de membresía de ejemplo
        $tiposMembresia = [
            [
                'nombre' => 'Mensual Básico',
                'duracion_dias' => 30,
                'precio' => 80000,
                'permite_congelacion' => true,
                'es_plan_escolar' => false,
                'condiciones' => 'Acceso a todas las áreas del gimnasio durante 30 días. Incluye uso de máquinas y pesas.',
            ],
            [
                'nombre' => 'Trimestral Premium',
                'duracion_dias' => 90,
                'precio' => 220000,
                'permite_congelacion' => true,
                'es_plan_escolar' => false,
                'condiciones' => 'Acceso completo por 90 días. Incluye clases grupales y asesoría nutricional básica.',
            ],
            [
                'nombre' => 'Tiquetera 10 Ingresos',
                'duracion_dias' => 30,
                'precio' => 50000,
                'permite_congelacion' => false,
                'es_plan_escolar' => false,
                'tiene_vigencia' => true,
                'vigencia_tiquetera_dias' => 60,
                'condiciones' => '10 ingresos válidos por 60 días. Ideal para personas con horarios variables.',
            ],
            [
                'nombre' => 'Plan Estudiante',
                'duracion_dias' => 30,
                'precio' => 60000,
                'permite_congelacion' => true,
                'es_plan_escolar' => true,
                'condiciones' => 'Descuento especial para estudiantes. Requiere carné estudiantil vigente.',
            ],
            [
                'nombre' => 'Tiquetera 5 Ingresos',
                'duracion_dias' => 15,
                'precio' => 30000,
                'permite_congelacion' => false,
                'es_plan_escolar' => false,
                'tiene_vigencia' => true,
                'vigencia_tiquetera_dias' => 30,
                'condiciones' => '5 ingresos válidos por 30 días. Perfecta para visitas ocasionales.',
            ],
        ];

        foreach ($tiposMembresia as $tipo) {
            TipoMembresia::firstOrCreate(
                ['nombre' => $tipo['nombre']],
                $tipo
            );
        }

        // Convenios de ejemplo
        $convenios = [
            [
                'nombre' => 'Convenio Universidad Nacional',
                'empresa' => 'Universidad Nacional de Colombia',
                'descuento' => 15,
                'activo' => true,
                'descripcion' => 'Descuento especial para estudiantes y empleados de la Universidad Nacional.',
                'vigencia_inicio' => now()->subMonths(3),
                'vigencia_fin' => now()->addYears(1),
                'condiciones' => 'Presentar carné o certificado laboral vigente.',
            ],
            [
                'nombre' => 'Convenio Empresa ABC',
                'empresa' => 'ABC Tecnología S.A.S.',
                'descuento' => 20,
                'activo' => true,
                'descripcion' => 'Beneficio corporativo para empleados de ABC Tecnología.',
                'vigencia_inicio' => now()->subMonths(1),
                'vigencia_fin' => now()->addMonths(11),
                'condiciones' => 'Válido únicamente para empleados activos de la empresa.',
            ],
            [
                'nombre' => 'Convenio Hospital Central',
                'empresa' => 'Hospital Central',
                'descuento' => 10,
                'activo' => true,
                'descripcion' => 'Descuento para personal médico y administrativo del Hospital Central.',
                'vigencia_inicio' => now()->subMonths(2),
                'vigencia_fin' => now()->addMonths(10),
                'condiciones' => 'Aplicable para personal de planta y contratistas.',
            ],
        ];

        foreach ($convenios as $convenio) {
            Convenio::firstOrCreate(
                ['nombre' => $convenio['nombre']],
                $convenio
            );
        }

        // Grupos familiares de ejemplo
        $gruposFamiliares = [
            [
                'nombre' => 'Familia García',
                'descuento' => 15,
                'descripcion' => 'Grupo familiar con descuento por múltiples membresías.',
            ],
            [
                'nombre' => 'Familia Rodríguez',
                'descuento' => 20,
                'descripcion' => 'Familia numerosa con beneficios especiales.',
            ],
            [
                'nombre' => 'Familia López',
                'descuento' => 10,
                'descripcion' => 'Grupo familiar básico.',
            ],
        ];

        foreach ($gruposFamiliares as $grupo) {
            GrupoFamiliar::firstOrCreate(
                ['nombre' => $grupo['nombre']],
                $grupo
            );
        }

        // Configuraciones adicionales
        $configuraciones = [
            [
                'clave' => 'mensaje_bienvenida',
                'valor' => '¡Bienvenido al Gimnasio Velocce! Disfruta tu entrenamiento.',
                'descripcion' => 'Mensaje que se muestra al registrar el ingreso',
                'tipo' => 'text',
            ],
            [
                'clave' => 'horario_apertura',
                'valor' => '05:00',
                'descripcion' => 'Hora de apertura del gimnasio',
                'tipo' => 'text',
            ],
            [
                'clave' => 'horario_cierre',
                'valor' => '22:00',
                'descripcion' => 'Hora de cierre del gimnasio',
                'tipo' => 'text',
            ],
            [
                'clave' => 'telefono_contacto',
                'valor' => '(601) 234-5678',
                'descripcion' => 'Teléfono principal del gimnasio',
                'tipo' => 'text',
            ],
            [
                'clave' => 'direccion_gimnasio',
                'valor' => 'Calle 123 #45-67, Bogotá, Colombia',
                'descripcion' => 'Dirección física del gimnasio',
                'tipo' => 'text',
            ],
            [
                'clave' => 'email_contacto',
                'valor' => 'info@velocce.com',
                'descripcion' => 'Correo electrónico de contacto',
                'tipo' => 'text',
            ],
        ];

        foreach ($configuraciones as $config) {
            Configuracion::firstOrCreate(
                ['clave' => $config['clave']],
                $config
            );
        }
    }
}
