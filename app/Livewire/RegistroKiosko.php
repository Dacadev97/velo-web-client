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

    public function registrarIngreso()
    {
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

        // Verificar si ya registró ingreso hoy
        $ingresoHoy = Ingreso::where('user_id', $this->usuario->id)
            ->whereDate('fecha', today())
            ->first();

        if ($ingresoHoy) {
            $this->mensaje = 'Ya registraste tu ingreso hoy a las ' . $ingresoHoy->hora->format('H:i') . '. ¡Buen entrenamiento!';
            $this->tipo = 'warning';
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

        // Verificar aforo máximo
        $aforoActual = Ingreso::aforoActual();
        $aforoMaximo = Configuracion::obtener('aforo_maximo', 50);

        if ($aforoActual >= $aforoMaximo) {
            $this->mensaje = "Aforo completo ({$aforoActual}/{$aforoMaximo}). Intenta más tarde.";
            $this->tipo = 'error';
            // Programar limpieza automática después de 5 segundos
            $this->dispatch('auto-limpiar');
            return;
        }

        // Procesar según tipo de membresía
        try {
            DB::transaction(function () {
                // Si es tiquetera, verificar usos restantes antes de registrar
                if ($this->membresia->esTiquetera()) {
                    $usosRestantes = $this->membresia->usos_restantes ?? 0;
                    if ($usosRestantes <= 0) {
                        throw new \Exception('No hay usos restantes en la tiquetera');
                    }
                }

                // Registrar ingreso
                Ingreso::create([
                    'user_id' => $this->usuario->id,
                    'fecha' => today(),
                    'hora' => now(),
                ]);

                // Si es tiquetera, descontar un uso
                if ($this->membresia->esTiquetera()) {
                    $this->procesarTiquetera();
                }
            });
        } catch (\Exception $e) {
            $this->mensaje = $e->getMessage();
            $this->tipo = 'error';
            $this->dispatch('auto-limpiar');
            return;
        }

        // Mostrar mensaje de bienvenida solo si no hay mensaje previo
        if (empty($this->mensaje)) {
            $this->mostrarMensajeBienvenida();
        }

        // Programar limpieza automática después de 5 segundos
        $this->dispatch('auto-limpiar');
    }

    private function procesarTiquetera()
    {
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

    private function mostrarMensajeBienvenida()
    {
        $tipoMembresia = $this->membresia->tipoMembresia;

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

        $this->mensaje = $this->procesarMensaje($mensaje);
        $this->tipo = 'success';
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
        // Limpiar todo
        $this->reset(['mensaje', 'tipo', 'documento']);

        // También limpiar variables internas
        $this->usuario = null;
        $this->membresia = null;

        // Disparar evento para limpiar la vista
        $this->dispatch('documento-limpiado');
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
        $this->validate($this->rulesIngresoOcasional, $this->messagesIngresoOcasional);

        try {
            DB::transaction(function () {
                // Verificar aforo máximo
                $aforoActual = Ingreso::aforoActual();
                $aforoMaximo = Configuracion::obtener('aforo_maximo', 50);

                if ($aforoActual >= $aforoMaximo) {
                    throw new \Exception("Aforo completo ({$aforoActual}/{$aforoMaximo}). Intenta más tarde.");
                }

                // Crear usuario temporal para el ingreso ocasional
                $usuarioOcasional = User::create([
                    'nombre' => $this->nombreOcasional,
                    'documento' => $this->documentoOcasional ?: 'SIN_DOCUMENTO_' . time(),
                    'email' => 'ocasional_' . time() . '@temporal.com',
                    'telefono' => '0000000000',
                    'fecha_nacimiento' => '1990-01-01',
                    'direccion' => 'Ingreso ocasional',
                    'password' => bcrypt('temporal_' . time()),
                    'is_admin' => false,
                    'tipo_usuario' => 'cliente',
                ]);

                // Registrar el ingreso
                Ingreso::create([
                    'user_id' => $usuarioOcasional->id,
                    'fecha' => today(),
                    'hora' => now(),
                    'valor_pagado' => $this->valorIngresoOcasional,
                    'es_ocasional' => true,
                ]);

                // Mostrar mensaje de éxito
                $this->mensaje = "¡Bienvenido {$this->nombreOcasional}!\n\nIngreso ocasional registrado exitosamente.\nValor pagado: $" . number_format($this->valorIngresoOcasional, 0, ',', '.') . "\n\n¡Disfruta tu entrenamiento!";
                $this->tipo = 'success';
            });

            // Cerrar modal y limpiar
            $this->cerrarModalIngresoOcasional();

            // Programar limpieza automática después de 5 segundos
            $this->dispatch('auto-limpiar');
        } catch (\Exception $e) {
            $this->mensaje = $e->getMessage();
            $this->tipo = 'error';
            $this->dispatch('auto-limpiar');
        }
    }

    public function render()
    {
        return view('livewire.registro-kiosko');
    }
}
