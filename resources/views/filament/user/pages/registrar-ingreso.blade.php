<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Estado actual del usuario -->
        <x-filament::section>
            <x-slot name="heading">
                Mi Estado Actual
            </x-slot>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @php
                    $user = auth()->user();
                    $membresiaActiva = $user->membresia_activa;
                    $ingresoHoy = $user->ingreso_hoy;
                    $aforoActual = \App\Models\Ingreso::aforoActual();
                    $aforoMaximo = \App\Models\Configuracion::obtener('aforo_maximo', 50);
                @endphp
                
                <!-- Membresía -->
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border">
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Mi Membresía</h3>
                    @if($membresiaActiva)
                        <p class="text-sm text-green-600 dark:text-green-400">
                            ✅ {{ $membresiaActiva->tipoMembresia->nombre }}
                        </p>
                        <p class="text-xs text-gray-500">
                            Válida hasta: {{ $membresiaActiva->fecha_fin->format('d/m/Y') }}
                        </p>
                        @if($membresiaActiva->dias_restantes <= 7 && $membresiaActiva->dias_restantes >= 0)
                            <p class="text-xs text-orange-500 mt-1">
                                ⚠️ Vence en {{ $membresiaActiva->dias_restantes }} días
                            </p>
                        @elseif($membresiaActiva->dias_restantes < 0)
                            <p class="text-xs text-red-500 mt-1">
                                ❌ Membresía vencida
                            </p>
                        @endif
                    @else
                        <p class="text-sm text-red-600 dark:text-red-400">
                            ❌ Sin membresía activa
                        </p>
                        <p class="text-xs text-gray-500">
                            Contacta a administración
                        </p>
                    @endif
                </div>
                
                <!-- Ingreso del día -->
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border">
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Ingreso de Hoy</h3>
                    @if($ingresoHoy)
                        <p class="text-sm text-green-600 dark:text-green-400">
                            ✅ Registrado a las {{ $ingresoHoy->hora->format('H:i') }}
                        </p>
                    @else
                        <p class="text-sm text-orange-600 dark:text-orange-400">
                            ⏰ Pendiente de registro
                        </p>
                    @endif
                </div>
                
                <!-- Aforo actual -->
                <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border">
                    <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Aforo Actual</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ $aforoActual }} / {{ $aforoMaximo }} personas
                    </p>
                    <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                        <div class="h-2 rounded-full" style="width: {{ ($aforoActual/$aforoMaximo)*100 }}%; background-color: #0889ff;"></div>
                    </div>
                </div>
            </div>
        </x-filament::section>
        
        <!-- Instrucciones -->
        <x-filament::section>
            <x-slot name="heading">
                Instrucciones
            </x-slot>
            
            <div class="prose dark:prose-invert max-w-none">
                <ol class="list-decimal list-inside space-y-2">
                    <li>Asegúrate de tener una membresía activa</li>
                    <li>Solo puedes registrar un ingreso por día</li>
                    <li>El registro se realiza automáticamente con la fecha y hora actual</li>
                    <li>Verifica que el aforo no esté completo</li>
                </ol>
                
                @if(!$membresiaActiva)
                    <div class="mt-4 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                        <h4 class="font-semibold text-red-800 dark:text-red-200">No tienes membresía activa</h4>
                        <p class="text-red-700 dark:text-red-300 text-sm mt-1">
                            Necesitas una membresía válida para registrar tu ingreso. Contacta a administración para activar tu membresía.
                        </p>
                    </div>
                @elseif($ingresoHoy)
                    <div class="mt-4 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
                        <h4 class="font-semibold text-green-800 dark:text-green-200">Ingreso ya registrado</h4>
                        <p class="text-green-700 dark:text-green-300 text-sm mt-1">
                            Ya registraste tu ingreso el día de hoy a las {{ $ingresoHoy->hora->format('H:i') }}. ¡Disfruta tu entrenamiento!
                        </p>
                    </div>
                @elseif($aforoActual >= $aforoMaximo)
                    <div class="mt-4 p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                        <h4 class="font-semibold text-yellow-800 dark:text-yellow-200">Aforo completo</h4>
                        <p class="text-yellow-700 dark:text-yellow-300 text-sm mt-1">
                            El gimnasio ha alcanzado su capacidad máxima ({{ $aforoMaximo }} personas). Intenta registrar tu ingreso más tarde.
                        </p>
                    </div>
                @else
                    <div class="mt-4 p-4 border rounded-lg" style="background-color: rgba(8, 137, 255, 0.1); border-color: rgba(8, 137, 255, 0.3);">
                        <h4 class="font-semibold" style="color: #0889ff;">Listo para entrenar</h4>
                        <p class="text-sm mt-1" style="color: #0677e0;">
                            Puedes registrar tu ingreso usando el botón en la parte superior de la página.
                        </p>
                    </div>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
