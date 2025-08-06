<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Configuracion;

class WhatsAppService
{
    private string $apiUrl;
    private string $token;
    private string $phoneNumberId;

    public function __construct()
    {
        $this->apiUrl = config('services.whatsapp.api_url', 'https://graph.facebook.com/v18.0');
        $this->token = config('services.whatsapp.token') ?? '';
        $this->phoneNumberId = config('services.whatsapp.phone_number_id') ?? '';
    }

    /**
     * Envía un mensaje de texto por WhatsApp
     */
    public function sendMessage(string $to, string $message): bool
    {
        try {
            // Limpiar el número de teléfono
            $to = $this->cleanPhoneNumber($to);

            if (!$this->isValidPhoneNumber($to)) {
                Log::warning("Número de teléfono inválido: {$to}");
                return false;
            }

            $httpClient = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->token,
                'Content-Type' => 'application/json',
            ]);

            // Deshabilitar verificación SSL en desarrollo
            if (config('app.env') === 'local') {
                $httpClient = $httpClient->withOptions([
                    'verify' => false,
                ]);
            }

            // Intentar enviar mensaje de texto libre primero
            $response = $httpClient->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'body' => $message
                ]
            ]);

            // Si falla (por ejemplo, número no autorizado), usar template hello_world como fallback
            if (!$response->successful() && config('app.env') === 'local') {
                Log::warning("Mensaje de texto libre falló, usando template hello_world como fallback", [
                    'error' => $response->json()
                ]);

                $response = $httpClient->post("{$this->apiUrl}/{$this->phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => 'hello_world',
                        'language' => [
                            'code' => 'en_US'
                        ]
                    ]
                ]);
            }

            if ($response->successful()) {
                Log::info("Mensaje WhatsApp enviado exitosamente a {$to}", [
                    'response' => $response->json(),
                    'status' => $response->status()
                ]);
                return true;
            } else {
                Log::error("Error enviando mensaje WhatsApp", [
                    'phone' => $to,
                    'response' => $response->json(),
                    'status' => $response->status()
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Excepción enviando mensaje WhatsApp: " . $e->getMessage(), [
                'phone' => $to,
                'message' => $message
            ]);
            return false;
        }
    }

    /**
     * Envía notificación de membresía activada
     */
    public function sendMembresiaActivada($usuario, $membresia): bool
    {
        $template = Configuracion::obtener(
            'whatsapp_membresia_activada',
            '🎉 ¡Hola {nombre}! Tu membresía {tipo_membresia} ha sido activada exitosamente. Válida desde {fecha_inicio} hasta {fecha_fin}. ¡Disfruta entrenar con nosotros! 💪'
        );

        $message = $this->replaceVariables($template, $usuario, $membresia);

        return $this->sendMessage($usuario->telefono, $message);
    }

    /**
     * Envía notificación de membresía congelada
     */
    public function sendMembresiaCongelada($usuario, $membresia): bool
    {
        $template = Configuracion::obtener(
            'whatsapp_membresia_congelada',
            '❄️ Hola {nombre}, tu membresía {tipo_membresia} ha sido congelada exitosamente. Podrás reactivarla cuando desees. Para más información contacta al gimnasio.'
        );

        $message = $this->replaceVariables($template, $usuario, $membresia);

        return $this->sendMessage($usuario->telefono, $message);
    }

    /**
     * Envía notificación de membresía descongelada
     */
    public function sendMembresiaDescongelada($usuario, $membresia): bool
    {
        $template = Configuracion::obtener(
            'whatsapp_membresia_descongelada',
            '🔥 ¡Hola {nombre}! Tu membresía {tipo_membresia} ha sido reactivada. Nueva fecha de vencimiento: {fecha_fin}. ¡Te esperamos para entrenar! 💪'
        );

        $message = $this->replaceVariables($template, $usuario, $membresia);

        return $this->sendMessage($usuario->telefono, $message);
    }

    /**
     * Envía notificación de membresía próxima a vencer
     */
    public function sendMembresiaProximaVencer($usuario, $membresia): bool
    {
        $template = Configuracion::obtener(
            'whatsapp_membresia_proxima_vencer',
            '⚠️ Hola {nombre}, tu membresía {tipo_membresia} vence el {fecha_fin} (en 3 días). ¡Renueva pronto para seguir disfrutando del gimnasio! 💪'
        );

        $message = $this->replaceVariables($template, $usuario, $membresia);

        return $this->sendMessage($usuario->telefono, $message);
    }

    /**
     * Envía notificación de membresía vencida
     */
    public function sendMembresiaVencida($usuario, $membresia): bool
    {
        $template = Configuracion::obtener(
            'whatsapp_membresia_vencida',
            '📅 Hola {nombre}, tu membresía {tipo_membresia} venció el {fecha_fin}. Renueva tu membresía para seguir entrenando con nosotros. ¡Te esperamos! 💪'
        );

        $message = $this->replaceVariables($template, $usuario, $membresia);

        return $this->sendMessage($usuario->telefono, $message);
    }

    /**
     * Envía mensaje de bienvenida para nuevos usuarios
     */
    public function sendBienvenida($usuario): bool
    {
        $template = Configuracion::obtener(
            'whatsapp_bienvenida',
            '🎉 ¡Bienvenido {nombre} a nuestro gimnasio! Estamos emocionados de tenerte como parte de nuestra familia fitness. ¡Que disfrutes tu primera sesión de entrenamiento! 💪'
        );

        $message = str_replace('{nombre}', $usuario->nombre, $template);

        return $this->sendMessage($usuario->telefono, $message);
    }

    /**
     * Reemplaza variables en el template del mensaje
     */
    private function replaceVariables(string $template, $usuario, $membresia = null): string
    {
        $variables = [
            '{nombre}' => $usuario->nombre,
            '{documento}' => $usuario->documento,
            '{telefono}' => $usuario->telefono,
        ];

        if ($membresia) {
            $variables['{tipo_membresia}'] = $membresia->tipoMembresia->nombre ?? 'N/A';
            $variables['{fecha_inicio}'] = $membresia->fecha_inicio ? $membresia->fecha_inicio->format('d/m/Y') : 'N/A';
            $variables['{fecha_fin}'] = $membresia->fecha_fin ? $membresia->fecha_fin->format('d/m/Y') : 'N/A';
            $variables['{estado}'] = $membresia->estado;
            $variables['{valor_pagado}'] = '$' . number_format($membresia->valor_pagado ?? 0, 0, ',', '.');
        }

        return str_replace(array_keys($variables), array_values($variables), $template);
    }

    /**
     * Limpia el número de teléfono
     */
    private function cleanPhoneNumber(string $phone): string
    {
        // Remover espacios, guiones y paréntesis
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        // Si ya empieza con +57, mantenerlo
        if (str_starts_with($phone, '+57') && strlen($phone) === 13) {
            return substr($phone, 1); // WhatsApp API espera sin el +
        }

        // Si empieza con 57 (código de Colombia), mantenerlo
        if (str_starts_with($phone, '57') && strlen($phone) === 12) {
            return $phone;
        }

        // Si es un número colombiano de 10 dígitos, agregar 57
        if (strlen($phone) === 10 && str_starts_with($phone, '3')) {
            return '57' . $phone;
        }

        return $phone;
    }

    /**
     * Valida si el número de teléfono es válido
     */
    private function isValidPhoneNumber(string $phone): bool
    {
        // Debe tener entre 10 y 15 dígitos
        return preg_match('/^\d{10,15}$/', $phone);
    }

    /**
     * Verifica si WhatsApp está configurado correctamente
     */
    public function isConfigured(): bool
    {
        return !empty($this->token) && !empty($this->phoneNumberId);
    }
}
