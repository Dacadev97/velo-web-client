<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\User;
use App\Models\Ingreso;
use App\Models\Membresia;
use App\Models\Configuracion;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RegistroKiosko extends Component
{
    public $documento = '';
    public $mensaje = '';
    public $tipo = '';
    public $usuario = null;
    public $membresia = null;

    // Propiedades para ingreso ocasional
    public $showModalIngresoOcasional = false;
    public $nombreOcasional = '';
    public $documentoOcasional = '';
    public $valorIngresoOcasional = 0;

    public function mount()
    {
        // Configurar Carbon en español
        Carbon::setLocale('es');
    }

    protected $rules = [
        'documento' => 'required|string|min:4',
    ];

    protected $messages = [
        'documento.required' => 'Por favor ingresa tu número de documento.',
        'documento.min' => 'El documento debe tener al menos 4 caracteres.',
    ];

    protected $rulesIngresoOcasional = [
        'nombreOcasional' => 'required|string|min:2|max:255',
        'documentoOcasional' => 'nullable|string|min:4|max:20',
        'valorIngresoOcasional' => 'required|numeric|min:0',
    ];

    protected $messagesIngresoOcasional = [
        'nombreOcasional.required' => 'El nombre es obligatorio.',
        'nombreOcasional.min' => 'El nombre debe tener al menos 2 caracteres.',
        'documentoOcasional.min' => 'El documento debe tener al menos 4 caracteres.',
        'valorIngresoOcasional.required' => 'El valor es obligatorio.',
        'valorIngresoOcasional.numeric' => 'El valor debe ser un número.',
        'valorIngresoOcasional.min' => 'El valor debe ser mayor a 0.',
    ];

    /**
     * Procesa un mensaje de configuración convirtiendo \n literales a saltos de línea reales
     */
    private function procesarMensaje($mensaje)
    {
        // Convertir \n literales a verdaderos saltos de línea
        return str_replace('\\n', "\n", $mensaje);
    }

    /**
     * Registra información de depuración (desactivado)
     */
    private function logDebug($mensaje, $data = [])
    {
        // Depuración desactivada
        // \Illuminate\Support\Facades\Log::channel('single')->debug("KIOSKO DEBUG: " . $mensaje, $data);
    }

    public function registrarIngreso()
    {
        $this->logDebug("Iniciando registrarIngreso con documento: " . substr($this->documento, 0, 3) . "***");

        // Limpiar completamente el estado antes de comenzar
        $this->reset(['mensaje', 'tipo']);
        $this->usuario = null;
        $this->membresia = null;

        // Indicar al frontend que debe hacer un reset completo del estado y UI
        $this->dispatch('estado-limpiado');
        $this->dispatch('reset-completo-ui');

        $this->validate();

        // Buscar usuario por documento
        $this->usuario = User::where('documento', $this->documento)
            ->where('is_admin', false)
            ->first();

        if (!$this->usuario) {
            $mensaje = Configuracion::obtener(
                'kiosko_mensaje_usuario_no_encontrado',
                'No se encontró un usuario registrado con el documento ingresado.\n\nPor favor verifica el número o contacta a recepción.'
            );
            $this->mensaje = $this->procesarMensaje($mensaje);
            $this->tipo = 'error';
            // Programar limpieza automática después de 5 segundos
            $this->dispatch('auto-limpiar');
            return;
        }

        // Verificar membresía activa usando el estado dinámico
        $this->membresia = $this->usuario->membresias()
            ->with('tipoMembresia')
            ->get()
            ->filter(function ($membresia) {
                return $membresia->estado_actual === 'activa';
            })
            ->sortByDesc('fecha_fin')
            ->first();

        // Si no encuentra activa, verificar si hay congelada para reactivar
        if (!$this->membresia) {
            $membresiaCongelada = $this->usuario->membresias()
                ->with('tipoMembresia')
                ->get()
                ->filter(function ($membresia) {
                    return $membresia->estado_actual === 'congelada';
                })
                ->sortByDesc('fecha_fin')
                ->first();

            if ($membresiaCongelada) {
                // Reactivar automáticamente la membresía congelada
                $membresiaCongelada->update(['fecha_congelacion' => null]);
                $this->membresia = $membresiaCongelada;

                // Procesar el ingreso normalmente después de reactivar
                $this->procesarIngresoNormal();

                // Mostrar mensaje personalizado de reactivación con información de membresía
                $this->mostrarMensajeReactivacion();
                return;
            }
        }

        if (!$this->membresia) {
            // Verificar si tiene membresía vencida
            $membresiaVencida = $this->usuario->membresias()
                ->with('tipoMembresia')
                ->get()
                ->filter(function ($membresia) {
                    return $membresia->estado_actual === 'vencida';
                })
                ->sortByDesc('fecha_fin')
                ->first();

            if ($membresiaVencida) {
                $mensaje = Configuracion::obtener(
                    'kiosko_mensaje_membresia_vencida',
                    'Tu membresía venció el {fecha}.\n\nPor favor renueva tu membresía en recepción para continuar disfrutando nuestros servicios.'
                );
                $mensaje = str_replace('{fecha}', $membresiaVencida->fecha_fin->format('d/m/Y'), $mensaje);
            } else {
                $mensaje = Configuracion::obtener(
                    'kiosko_mensaje_sin_membresia',
                    'No tienes una membresía activa.\n\nPor favor acércate a recepción para adquirir tu membresía.'
                );
            }

            $this->mensaje = $this->procesarMensaje($mensaje);
            $this->tipo = 'error';
            // Programar limpieza automática después de 5 segundos
            $this->dispatch('auto-limpiar');
            return;
        }

        // Procesar ingreso normal
        $this->procesarIngresoNormal();
    }

    /**
     * Procesa el ingreso normal (verificación de aforo y registro)
     */
    private function procesarIngresoNormal()
    {
        $usuarioId = $this->usuario->id;
        $fechaHoy = today();
        $fechaHoyStr = $fechaHoy->format('Y-m-d');

        $this->logDebug("=== INICIANDO PROCESO DE INGRESO ===", [
            'usuario_id' => $usuarioId,
            'nombre' => $this->usuario->nombre,
            'documento' => $this->usuario->documento,
            'fecha' => $fechaHoyStr,
            'timestamp' => now()->format('Y-m-d H:i:s.u'),
            'session_id' => session()->getId()
        ]);

        // ------------- PASO 1: VERIFICACIÓN INICIAL (FUERA DE TRANSACCIÓN) -------------
        // Primero verificamos sin transacción para tener un log claro
        $verificacionPrevia = Ingreso::where('user_id', $usuarioId)
            ->whereDate('fecha', $fechaHoy)
            ->exists();

        $this->logDebug("VERIFICACIÓN PREVIA (FUERA DE TRANSACCIÓN)", [
            'existe_ingreso_previo' => $verificacionPrevia ? 'SI' : 'NO',
            'usuario_id' => $usuarioId,
            'fecha_consulta' => $fechaHoy->format('Y-m-d'),
        ]);

        // ------------- PASO 2: VERIFICACIÓN CON TRANSACCIÓN -------------
        // Ahora verificamos dentro de una transacción para garantizar la integridad
        $ingresoExistente = null;

        try {
            // Iniciar transacción
            DB::beginTransaction();

            $this->logDebug("TRANSACCIÓN INICIADA");

            // Bloquear fila del usuario para evitar condiciones de carrera
            $usuario = User::where('id', $usuarioId)->lockForUpdate()->first();

            // Verificar si ya existe un ingreso hoy con lock
            $ingresoExistente = Ingreso::where('user_id', $usuarioId)
                ->whereDate('fecha', $fechaHoy)
                ->first();

            $this->logDebug("VERIFICACIÓN CON TRANSACCIÓN Y LOCK", [
                'existe_ingreso' => $ingresoExistente ? 'SI' : 'NO',
                'ingreso_id' => $ingresoExistente ? $ingresoExistente->id : null,
                'usuario_id' => $usuarioId,
                'fecha_consulta' => $fechaHoy->format('Y-m-d'),
            ]);

            // Si ya existe un ingreso, mostramos mensaje y salimos
            if ($ingresoExistente) {
                // Confirmar la transacción y salir
                DB::commit();
                $this->logDebug("TRANSACCIÓN CONFIRMADA - INGRESO DUPLICADO DETECTADO");

                $horaFormateada = Carbon::parse($ingresoExistente->hora)->format('H:i');
                $mensaje = Configuracion::obtener(
                    'kiosko_mensaje_ingreso_duplicado',
                    '¡ATENCIÓN! Ya has registrado tu ingreso anteriormente hoy a las {hora}.\n\nNo es necesario que vuelvas a registrarte.\n\n¡Buen entrenamiento!'
                );
                $mensaje = str_replace('{hora}', $horaFormateada, $mensaje);
                $this->mensaje = $this->procesarMensaje($mensaje);
                $this->tipo = 'warning';

                // IMPORTANTE: Forzar un reset completo del estado de la UI antes de mostrar este mensaje
                $this->dispatch('reset-completo-ui');

                // Generar un ID único para este mensaje
                $mensajeId = 'duplicado-' . $usuarioId . '-' . time();
                $this->logDebug("Generando mensaje de duplicado con ID único", [
                    'mensaje_id' => $mensajeId
                ]);

                // Notificar al frontend sobre el mensaje de duplicado
                $this->dispatch('mensaje-mostrado', [
                    'tipo' => 'warning',
                    'mensaje' => $this->mensaje,
                    'id' => $mensajeId
                ]);

                // Programar limpieza automática
                $this->dispatch('auto-limpiar');

                $this->logDebug("Ingreso duplicado detectado, terminando", [
                    'ingreso_id' => $ingresoExistente->id,
                    'hora' => $horaFormateada,
                    'mensaje_id' => $mensajeId
                ]);

                return; // TERMINAMOS AQUÍ SI YA EXISTE INGRESO
            }

            // ------------- PASO 2: VERIFICACIONES ADICIONALES -------------
            // Verificar aforo máximo (dentro de la transacción)
            $aforoActual = Ingreso::whereDate('fecha', $fechaHoy)->count();
            $aforoMaximo = Configuracion::obtener('aforo_maximo', 50);

            $this->logDebug("Verificación de aforo", [
                'aforo_actual' => $aforoActual,
                'aforo_maximo' => $aforoMaximo
            ]);

            if ($aforoActual >= $aforoMaximo) {
                // Confirmar transacción antes de salir
                DB::commit();

                $mensaje = Configuracion::obtener(
                    'kiosko_mensaje_aforo_completo',
                    'Aforo completo ({actual}/{maximo}). Intenta más tarde.'
                );
                $mensaje = str_replace(['{actual}', '{maximo}'], [$aforoActual, $aforoMaximo], $mensaje);
                $this->mensaje = $this->procesarMensaje($mensaje);
                $this->tipo = 'error';
                $this->dispatch('auto-limpiar');
                return;
            }

            // Verificar tiquetera si aplica
            if ($this->membresia->esTiquetera()) {
                $usosRestantes = $this->membresia->usos_restantes ?? 0;

                $this->logDebug("Verificación de tiquetera", [
                    'membresia_id' => $this->membresia->id,
                    'usos_restantes' => $usosRestantes
                ]);

                if ($usosRestantes <= 0) {
                    // Confirmar transacción antes de salir
                    DB::commit();

                    $mensaje = Configuracion::obtener(
                        'kiosko_mensaje_tiquetera_agotada',
                        'No hay usos restantes en la tiquetera. Por favor renueva tu membresía.'
                    );
                    $this->mensaje = $this->procesarMensaje($mensaje);
                    $this->tipo = 'error';
                    $this->dispatch('auto-limpiar');
                    return;
                }
            }

            // ------------- PASO 3: REGISTRO DE INGRESO -------------
            $this->logDebug("Iniciando registro de ingreso");

            // Si tiene tiquetera, actualizar usos restantes
            if ($this->membresia->esTiquetera()) {
                // Para tiqueteras, descontar un uso restante
                $usosRestantes = $this->membresia->usos_restantes ?? 0;

                $this->membresia->update([
                    'usos_restantes' => $usosRestantes - 1
                ]);

                // Si se agotaron los usos, marcar como vencida
                if ($usosRestantes - 1 <= 0) {
                    $this->membresia->update(['estado' => 'vencida']);
                }
            }

            // Crear el ingreso (dentro de la transacción)
            $this->logDebug("CREANDO NUEVO INGRESO dentro de la transacción");

            $nuevoIngreso = Ingreso::create([
                'user_id' => $usuarioId,
                'fecha' => $fechaHoyStr,
                'hora' => now()
            ]);

            // Confirmar la transacción
            DB::commit();
            $this->logDebug("TRANSACCIÓN CONFIRMADA - NUEVO INGRESO CREADO");

            $this->logDebug("Ingreso registrado exitosamente", [
                'id' => $nuevoIngreso->id,
                'fecha' => $nuevoIngreso->fecha->format('Y-m-d'),
                'hora' => $nuevoIngreso->hora->format('H:i:s')
            ]);

            // Forzar un reset completo del estado de la UI antes de mostrar el mensaje
            $this->dispatch('reset-completo-ui');

            // Mostrar mensaje de bienvenida
            $this->mostrarMensajeBienvenida();
            $this->dispatch('auto-limpiar');
        } catch (\Exception $e) {
            // Revertir la transacción en caso de error
            DB::rollBack();

            $this->logDebug("ERROR AL REGISTRAR INGRESO: " . $e->getMessage(), [
                'excepcion' => get_class($e),
                'trace' => $e->getTraceAsString()
            ]);

            $this->mensaje = Configuracion::obtener(
                'kiosko_mensaje_error_sistema',
                'Error en el sistema. Por favor intenta nuevamente o contacta a recepción.'
            );
            $this->tipo = 'error';
            $this->dispatch('auto-limpiar');
        }
    }

    // El método procesarTiquetera ha sido integrado directamente en procesarIngresoNormal

    private function mostrarMensajeBienvenida()
    {
        $tipoMembresia = $this->membresia->tipoMembresia;
        $usuarioId = $this->usuario->id;

        // Obtener plantilla de mensaje de bienvenida
        $plantillaBienvenida = Configuracion::obtener(
            'kiosko_mensaje_bienvenida',
            '¡Hola {nombre}!\n\nBienvenido al Club Velocce\nDisfruta tu entrenamiento'
        );

        // Construir información de la membresía
        $infoMembresia = '';
        if ($this->membresia->esTiquetera()) {
            $usosRestantes = $this->membresia->usos_restantes ?? 0;
            $usosTotales = $tipoMembresia->duracion_dias ?? 0;
            $infoMembresia = "\n\nMembresía: {$tipoMembresia->nombre}\n";
            $infoMembresia .= "Ingresos restantes: {$usosRestantes}/{$usosTotales}\n";
            $infoMembresia .= "Vence el: {$this->membresia->fecha_fin->format('d/m/Y')}";
        } else {
            $diasRestantes = now()->diffInDays($this->membresia->fecha_fin, false);
            $estadoDias = $diasRestantes >= 0 ? $diasRestantes : 'Vencida';
            $infoMembresia = "\n\nMembresía: {$tipoMembresia->nombre}\n";
            $infoMembresia .= "Días restantes: {$estadoDias}\n";
            $infoMembresia .= "Vence el: {$this->membresia->fecha_fin->format('d/m/Y')}";
        }

        // Reemplazar variables en la plantilla
        $mensaje = str_replace('{nombre}', $this->usuario->nombre, $plantillaBienvenida);
        $mensaje .= $infoMembresia;

        // Procesar y guardar mensaje
        $this->mensaje = $this->procesarMensaje($mensaje);
        $this->tipo = 'success';

        // Generar un ID único para este mensaje de bienvenida
        $mensajeId = 'bienvenida-' . $usuarioId . '-' . time();

        $this->logDebug("MOSTRADO MENSAJE DE BIENVENIDA", [
            'usuario_id' => $usuarioId,
            'tipo' => 'success',
            'mensaje_id' => $mensajeId
        ]);

        // Notificar al frontend sobre el nuevo mensaje con un ID único para evitar confusiones
        $this->dispatch('mensaje-mostrado', [
            'tipo' => 'success',
            'mensaje' => $this->mensaje,
            'id' => $mensajeId
        ]);

        $this->logDebug("Mensaje de bienvenida enviado al frontend", [
            'tipo' => 'success',
            'mensaje_id' => $mensajeId,
            'mensaje' => substr($this->mensaje, 0, 50) . '...',
            'timestamp' => now()->format('H:i:s.u')
        ]);
    }

    private function mostrarMensajeReactivacion()
    {
        $tipoMembresia = $this->membresia->tipoMembresia;

        // Obtener plantilla de mensaje de reactivación desde configuraciones
        $mensajeReactivacion = Configuracion::obtener(
            'kiosko_mensaje_membresia_reactivada',
            '¡Tu membresía ha sido reactivada automáticamente!\n\n¡Hola {nombre}!\nBienvenido de vuelta al Club Velocce'
        );

        // Construir información de la membresía
        $infoMembresia = '';
        if ($this->membresia->esTiquetera()) {
            $usosRestantes = $this->membresia->usos_restantes ?? 0;
            $usosTotales = $tipoMembresia->duracion_dias ?? 0;
            $infoMembresia = "\n\nMembresía: {$tipoMembresia->nombre}\n";
            $infoMembresia .= "Ingresos restantes: {$usosRestantes}/{$usosTotales}\n";
            $infoMembresia .= "Vence el: {$this->membresia->fecha_fin->format('d/m/Y')}";
        } else {
            $diasRestantes = now()->diffInDays($this->membresia->fecha_fin, false);
            $estadoDias = $diasRestantes >= 0 ? $diasRestantes : 'Vencida';
            $infoMembresia = "\n\nMembresía: {$tipoMembresia->nombre}\n";
            $infoMembresia .= "Días restantes: {$estadoDias}\n";
            $infoMembresia .= "Vence el: {$this->membresia->fecha_fin->format('d/m/Y')}";
        }

        // Reemplazar variables en la plantilla y agregar información de membresía
        $mensaje = str_replace('{nombre}', $this->usuario->nombre, $mensajeReactivacion);
        $mensaje .= $infoMembresia;

        $this->mensaje = $this->procesarMensaje($mensaje);
        $this->tipo = 'success';
    }

    public function limpiarMensaje()
    {
        $this->logDebug("Ejecutando limpiarMensaje - Reset completo del estado");

        // Limpiar todo el estado en el backend
        $this->reset(['mensaje', 'tipo', 'documento']);

        // También limpiar variables internas
        $this->usuario = null;
        $this->membresia = null;

        // Disparar evento para limpiar la vista
        $this->dispatch('documento-limpiado');

        // Forzar una actualización de la UI
        $this->dispatch('estado-limpiado');
    }

    // Método para recibir notificaciones del frontend
    public function notificarMensajeLimpiado()
    {
        $this->logDebug("Notificación recibida: El frontend limpió el mensaje");
        // Asegurarse de que el estado en el backend esté sincronizado
        $this->reset(['mensaje', 'tipo']);
    }

    // Métodos para ingreso ocasional
    public function abrirModalIngresoOcasional()
    {
        $this->showModalIngresoOcasional = true;
        $this->reset(['nombreOcasional', 'documentoOcasional', 'valorIngresoOcasional']);

        // Establecer valor por defecto desde configuración
        $this->valorIngresoOcasional = Configuracion::obtener('valor_ingreso_ocasional', 15000);
    }

    public function cerrarModalIngresoOcasional()
    {
        $this->showModalIngresoOcasional = false;
        $this->reset(['nombreOcasional', 'documentoOcasional', 'valorIngresoOcasional']);
    }

    public function registrarIngresoOcasional()
    {
        $this->logDebug("Iniciando registrarIngresoOcasional", [
            'nombre' => $this->nombreOcasional,
            'documento' => $this->documentoOcasional ? substr($this->documentoOcasional, 0, 3) . '***' : null,
            'valor' => $this->valorIngresoOcasional
        ]);

        $this->validate($this->rulesIngresoOcasional, $this->messagesIngresoOcasional);

        $fechaHoy = today();
        $fechaHoyStr = $fechaHoy->format('Y-m-d');

        // ------------- PASO 1: VERIFICACIONES INICIALES -------------

        // Verificar aforo máximo (sin transacción)
        $aforoActual = Ingreso::whereDate('fecha', $fechaHoy)->count();
        $aforoMaximo = Configuracion::obtener('aforo_maximo', 50);

        $this->logDebug("Verificación de aforo (ingreso ocasional)", [
            'aforo_actual' => $aforoActual,
            'aforo_maximo' => $aforoMaximo
        ]);

        if ($aforoActual >= $aforoMaximo) {
            $this->logDebug("Aforo completo para ingreso ocasional");

            $mensaje = Configuracion::obtener(
                'kiosko_mensaje_aforo_completo',
                'Aforo completo ({actual}/{maximo}). Intenta más tarde.'
            );
            $mensaje = str_replace(['{actual}', '{maximo}'], [$aforoActual, $aforoMaximo], $mensaje);
            $this->mensaje = $this->procesarMensaje($mensaje);
            $this->tipo = 'error';
            $this->dispatch('auto-limpiar');
            return;
        }

        // ------------- PASO 2: REGISTRO DE INGRESO -------------
        try {
            $this->logDebug("Iniciando registro de ingreso ocasional");

            // Crear el ingreso ocasional
            $nuevoIngreso = Ingreso::create([
                'user_id' => null, // No asociamos a ningún usuario
                'fecha' => $fechaHoyStr, // Usar el string de fecha
                'hora' => now(),
                'valor_pagado' => $this->valorIngresoOcasional,
                'es_ocasional' => true,
                'nombre_ocasional' => $this->nombreOcasional,
                'documento_ocasional' => $this->documentoOcasional,
            ]);

            $this->logDebug("Ingreso ocasional registrado exitosamente", [
                'id' => $nuevoIngreso->id,
                'fecha' => $nuevoIngreso->fecha->format('Y-m-d'),
                'hora' => $nuevoIngreso->hora->format('H:i:s')
            ]);

            // Mostrar mensaje de éxito
            $mensaje = Configuracion::obtener(
                'kiosko_mensaje_ingreso_ocasional',
                '¡Bienvenido {nombre}!\n\nIngreso ocasional registrado exitosamente.\nValor pagado: ${valor}\n\n¡Disfruta tu entrenamiento!'
            );
            $mensaje = str_replace(
                ['{nombre}', '{valor}'],
                [$this->nombreOcasional, number_format($this->valorIngresoOcasional, 0, ',', '.')],
                $mensaje
            );
            $this->mensaje = $this->procesarMensaje($mensaje);
            $this->tipo = 'success';

            // Cerrar modal y limpiar
            $this->cerrarModalIngresoOcasional();

            // Programar limpieza automática después de 5 segundos
            $this->dispatch('auto-limpiar');
        } catch (\Exception $e) {
            $this->logDebug("ERROR AL REGISTRAR INGRESO OCASIONAL: " . $e->getMessage(), [
                'excepcion' => get_class($e),
                'trace' => $e->getTraceAsString()
            ]);

            $this->mensaje = Configuracion::obtener(
                'kiosko_mensaje_error_sistema',
                'Error en el sistema. Por favor intenta nuevamente o contacta a recepción.'
            );
            $this->tipo = 'error';
            $this->dispatch('auto-limpiar');
        }
    }

    public function render()
    {
        return view('livewire.registro-kiosko');
    }
}
