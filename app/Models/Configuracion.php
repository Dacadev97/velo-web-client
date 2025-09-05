<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    use HasFactory;

    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
        'tipo',
    ];

    // Método estático para obtener configuración por clave
    public static function obtener($clave, $default = null)
    {
        $config = static::where('clave', $clave)->first();

        if (!$config) {
            return $default;
        }

        return match ($config->tipo) {
            'boolean' => filter_var($config->valor, FILTER_VALIDATE_BOOLEAN),
            'number' => (float) $config->valor,
            'json' => json_decode($config->valor, true),
            default => $config->valor,
        };
    }

    // Método estático para establecer configuración
    public static function establecer($clave, $valor, $descripcion = null, $tipo = 'text')
    {
        return static::updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => is_array($valor) ? json_encode($valor) : $valor,
                'descripcion' => $descripcion,
                'tipo' => $tipo,
            ]
        );
    }

    // Configuraciones por defecto del sistema
    public static function configuracionesPorDefecto()
    {
        return [
            'aforo_maximo' => [
                'valor' => '50',
                'descripcion' => 'Número máximo de personas permitidas simultáneamente',
                'tipo' => 'number'
            ],
            'bienvenida_usuario' => [
                'valor' => 'Bienvenido al Gimnasio Velocce',
                'descripcion' => 'Mensaje de bienvenida para usuarios',
                'tipo' => 'text'
            ],
            'whatsapp_api_key' => [
                'valor' => '',
                'descripcion' => 'API Key para envío de mensajes WhatsApp',
                'tipo' => 'text'
            ],
            'whatsapp_template_vencimiento' => [
                'valor' => 'Hola {nombre}, tu membresía vence el {fecha}. Renueva antes para no perder beneficios.',
                'descripcion' => 'Plantilla de mensaje para vencimiento de membresía',
                'tipo' => 'text'
            ],
            'notificar_vencimiento' => [
                'valor' => 'true',
                'descripcion' => 'Activar notificaciones de vencimiento',
                'tipo' => 'boolean'
            ],
            // Mensajes del Kiosko
            'kiosko_titulo_bienvenida' => [
                'valor' => '¡Bienvenido!',
                'descripcion' => 'Título del popup de bienvenida en el kiosko',
                'tipo' => 'text'
            ],
            'kiosko_titulo_error' => [
                'valor' => 'Error',
                'descripcion' => 'Título del popup de error en el kiosko',
                'tipo' => 'text'
            ],
            'kiosko_titulo_aviso' => [
                'valor' => 'Aviso',
                'descripcion' => 'Título del popup de aviso en el kiosko',
                'tipo' => 'text'
            ],
            'kiosko_mensaje_bienvenida' => [
                'valor' => '¡Hola {nombre}!\n\nBienvenido al Club Velocce\nDisfruta tu entrenamiento',
                'descripcion' => 'Mensaje de bienvenida del kiosko. Usa {nombre} para el nombre del usuario',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_usuario_no_encontrado' => [
                'valor' => 'No se encontró un usuario registrado con el documento ingresado.\n\nPor favor verifica el número o contacta a recepción.',
                'descripcion' => 'Mensaje cuando no se encuentra el usuario en el kiosko',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_membresia_vencida' => [
                'valor' => 'Tu membresía venció el {fecha}.\n\nPor favor renueva tu membresía en recepción para continuar disfrutando nuestros servicios.',
                'descripcion' => 'Mensaje cuando la membresía está vencida. Usa {fecha} para la fecha de vencimiento',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_membresia_congelada' => [
                'valor' => 'Tu membresía está actualmente congelada.\n\nContacta a recepción para reactivarla.',
                'descripcion' => 'Mensaje cuando la membresía está congelada',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_sin_membresia' => [
                'valor' => 'No tienes una membresía activa.\n\nPor favor acércate a recepción para adquirir tu membresía.',
                'descripcion' => 'Mensaje cuando el usuario no tiene membresía activa',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_ingreso_duplicado' => [
                'valor' => 'Ya registraste tu ingreso hoy a las {hora}. ¡Buen entrenamiento!',
                'descripcion' => 'Mensaje cuando el usuario ya registró ingreso hoy. Usa {hora} para mostrar la hora del ingreso',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_aforo_completo' => [
                'valor' => 'Aforo completo ({actual}/{maximo}). Intenta más tarde.',
                'descripcion' => 'Mensaje cuando se alcanza el aforo máximo. Usa {actual} y {maximo} para mostrar valores',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_tiquetera_agotada' => [
                'valor' => 'No hay usos restantes en la tiquetera. Por favor renueva tu membresía.',
                'descripcion' => 'Mensaje cuando se agotaron los usos de una tiquetera',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_ingreso_ocasional' => [
                'valor' => '¡Bienvenido {nombre}!\n\nIngreso ocasional registrado exitosamente.\nValor pagado: ${valor}\n\n¡Disfruta tu entrenamiento!',
                'descripcion' => 'Mensaje de bienvenida para ingresos ocasionales. Usa {nombre} y {valor} como variables',
                'tipo' => 'textarea'
            ],
            'kiosko_mensaje_error_sistema' => [
                'valor' => 'Error en el sistema. Por favor intenta nuevamente o contacta a recepción.',
                'descripcion' => 'Mensaje cuando ocurre un error técnico inesperado',
                'tipo' => 'textarea'
            ],
            'kiosko_footer_ayuda' => [
                'valor' => '¿Problemas para ingresar? Contacta a recepción',
                'descripcion' => 'Mensaje de ayuda en el footer del kiosko',
                'tipo' => 'text'
            ],
            'kiosko_footer_version' => [
                'valor' => 'Sistema de gestión Club Velocce v1.0',
                'descripcion' => 'Texto de versión en el footer del kiosko',
                'tipo' => 'text'
            ],
            'valor_ingreso_ocasional' => [
                'valor' => '15000',
                'descripcion' => 'Valor por defecto para ingresos ocasionales (pago por día)',
                'tipo' => 'number'
            ],

            // Plantillas de mensajes WhatsApp
            'whatsapp_membresia_activada' => [
                'valor' => '🎉 ¡Hola {nombre}! Tu membresía {tipo_membresia} ha sido activada exitosamente. Válida desde {fecha_inicio} hasta {fecha_fin}. ¡Disfruta entrenar con nosotros! 💪',
                'descripcion' => 'Mensaje cuando se activa una membresía. Variables disponibles: {nombre}, {tipo_membresia}, {fecha_inicio}, {fecha_fin}',
                'tipo' => 'textarea'
            ],
            'whatsapp_membresia_congelada' => [
                'valor' => '❄️ Hola {nombre}, tu membresía {tipo_membresia} ha sido congelada exitosamente. Podrás reactivarla cuando desees. Para más información contacta al gimnasio.',
                'descripcion' => 'Mensaje cuando se congela una membresía. Variables disponibles: {nombre}, {tipo_membresia}',
                'tipo' => 'textarea'
            ],
            'whatsapp_membresia_descongelada' => [
                'valor' => '🔥 ¡Hola {nombre}! Tu membresía {tipo_membresia} ha sido reactivada. Nueva fecha de vencimiento: {fecha_fin}. ¡Te esperamos para entrenar! 💪',
                'descripcion' => 'Mensaje cuando se descongela una membresía. Variables disponibles: {nombre}, {tipo_membresia}, {fecha_fin}',
                'tipo' => 'textarea'
            ],
            'whatsapp_membresia_proxima_vencer' => [
                'valor' => '⚠️ Hola {nombre}, tu membresía {tipo_membresia} vence el {fecha_fin} (en 3 días). ¡Renueva pronto para seguir disfrutando del gimnasio! 💪',
                'descripcion' => 'Mensaje cuando faltan 3 días para vencer. Variables disponibles: {nombre}, {tipo_membresia}, {fecha_fin}',
                'tipo' => 'textarea'
            ],
            'whatsapp_membresia_vencida' => [
                'valor' => '📅 Hola {nombre}, tu membresía {tipo_membresia} venció el {fecha_fin}. Renueva tu membresía para seguir entrenando con nosotros. ¡Te esperamos! 💪',
                'descripcion' => 'Mensaje cuando la membresía ya venció. Variables disponibles: {nombre}, {tipo_membresia}, {fecha_fin}',
                'tipo' => 'textarea'
            ],
            'whatsapp_bienvenida' => [
                'valor' => '🎉 ¡Bienvenido {nombre} a nuestro gimnasio! Estamos emocionados de tenerte como parte de nuestra familia fitness. ¡Que disfrutes tu primera sesión de entrenamiento! 💪',
                'descripcion' => 'Mensaje de bienvenida para nuevos usuarios. Variables disponibles: {nombre}',
                'tipo' => 'textarea'
            ],
        ];
    }
}
