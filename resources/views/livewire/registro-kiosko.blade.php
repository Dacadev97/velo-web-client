<div>
    <div class="min-h-screen h-screen bg-gradient-to-br from-blue-900 via-[#0889ff] to-indigo-900 relative overflow-hidden flex flex-col pb-16">
        <!-- Elementos decorativos de fondo -->
        <div class="absolute inset-0 bg-black bg-opacity-20"></div>
        <div class="absolute top-0 left-0 w-full h-full pointer-events-none">
            <div class="absolute top-10 left-10 w-16 h-16 sm:w-24 sm:h-24 lg:w-32 lg:h-32 bg-white bg-opacity-10 rounded-full blur-xl"></div>
            <div class="absolute top-40 right-20 w-12 h-12 sm:w-16 sm:h-16 lg:w-24 lg:h-24 bg-white bg-opacity-5 rounded-full blur-lg"></div>
            <div class="absolute bottom-20 left-1/4 w-20 h-20 sm:w-28 sm:h-28 lg:w-40 lg:h-40 bg-white bg-opacity-5 rounded-full blur-2xl"></div>
        </div>

        <div class="relative z-10 flex flex-col h-full p-3 sm:p-4 md:p-6">
            <!-- Header ajustado -->
            <div class="text-center mb-4 sm:mb-6 lg:mb-8">
                <div class="mb-3 sm:mb-4 lg:mb-6">
                    <div class="inline-block p-2 sm:p-3 lg:p-4 bg-white rounded-full mb-2 sm:mb-3">
                        <img src="{{ asset('images/logo.png') }}" alt="Club Velocce Logo" class="w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 lg:w-32 lg:h-32 object-contain">
                    </div>
                </div>
                <p class="text-blue-200 text-sm sm:text-lg lg:text-xl font-light">Sistema de Registro de Ingreso</p>
                <div class="mt-2 sm:mt-3 text-blue-300 text-sm sm:text-base lg:text-lg">
                    @php
                        $fechaEspanol = [
                            'Monday' => 'Lunes',
                            'Tuesday' => 'Martes', 
                            'Wednesday' => 'Miércoles',
                            'Thursday' => 'Jueves',
                            'Friday' => 'Viernes',
                            'Saturday' => 'Sábado',
                            'Sunday' => 'Domingo',
                            'January' => 'enero',
                            'February' => 'febrero',
                            'March' => 'marzo',
                            'April' => 'abril',
                            'May' => 'mayo',
                            'June' => 'junio',
                            'July' => 'julio',
                            'August' => 'agosto',
                            'September' => 'septiembre',
                            'October' => 'octubre',
                            'November' => 'noviembre',
                            'December' => 'diciembre'
                        ];
                        $fechaIngles = now()->format('l, d \d\e F \d\e Y');
                        $fechaEspanolizada = str_replace(array_keys($fechaEspanol), array_values($fechaEspanol), $fechaIngles);
                    @endphp
                    {{ $fechaEspanolizada }}
                </div>
                <div class="mt-1 sm:mt-2 text-blue-300 text-lg sm:text-xl lg:text-2xl font-semibold" x-data="{ 
                    time: '{{ now()->format('H:i:s') }}',
                    updateTime() {
                        const now = new Date();
                        this.time = now.toLocaleTimeString('es-ES', { 
                            hour: '2-digit', 
                            minute: '2-digit', 
                            second: '2-digit',
                            hour12: false 
                        });
                    }
                }" 
                x-init="setInterval(() => updateTime(), 1000)" 
                x-text="time">
                </div>
            </div>

            <!-- Formulario Principal centrado y ajustado -->
            <div class="flex-1 flex items-center justify-center px-2 sm:px-4">
                <div class="max-w-sm sm:max-w-md lg:max-w-lg w-full">
                    <div class="bg-white bg-opacity-95 backdrop-blur-sm rounded-2xl sm:rounded-3xl shadow-2xl p-4 sm:p-6 lg:p-8 border border-white border-opacity-20">
                        <form wire:submit.prevent="registrarIngreso" class="space-y-4 sm:space-y-6">
                            <div class="text-center mb-4 sm:mb-6">
                                <h2 class="text-xl sm:text-2xl font-bold text-gray-800 mb-2">Registra tu Ingreso</h2>
                                <p class="text-gray-600 text-base sm:text-lg">Ingresa tu número de documento</p>
                            </div>

                            <div>

                                <input 
                                    type="text" 
                                    id="documento"
                                    wire:model="documento"
                                    wire:keydown.enter="registrarIngreso"
                                    class="w-full px-4 sm:px-6 py-3 sm:py-5 text-xl sm:text-2xl border-2 sm:border-3 border-gray-300 rounded-xl sm:rounded-2xl focus:ring-4 focus:ring-[#0889ff] focus:border-[#0889ff] text-center font-mono bg-gray-50 transition-all duration-300 hover:bg-white"
                                    placeholder="12345678"
                                    autofocus
                                    maxlength="20"
                                >
                                @error('documento') 
                                    <p class="mt-2 sm:mt-3 text-red-600 text-base sm:text-lg text-center animate-pulse">{{ $message }}</p>
                                @enderror
                            </div>

                            <button 
                                type="submit"
                                class="w-full bg-gradient-to-r from-[#0889ff] to-[#0677e0] hover:from-[#0677e0] hover:to-[#0565c4] text-white font-bold py-3 sm:py-5 px-6 sm:px-8 rounded-xl sm:rounded-2xl text-lg sm:text-xl transition-all duration-300 shadow-xl transform hover:scale-105 hover:shadow-2xl focus:outline-none focus:ring-4 focus:ring-[#0889ff] focus:ring-opacity-50"
                                wire:loading.attr="disabled"
                                wire:loading.class="opacity-50 cursor-not-allowed transform-none"
                            >
                                <span wire:loading.remove class="flex items-center justify-center">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 mr-2 sm:mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Registrar Ingreso
                                </span>
                                <span wire:loading class="flex items-center justify-center">
                                    <svg class="animate-spin w-5 h-5 sm:w-6 sm:h-6 mr-2 sm:mr-3" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Procesando...
                                </span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Footer compacto -->
            <div class="text-center py-2 sm:py-4">
                <div class="text-blue-200 text-xs sm:text-sm mb-1 sm:mb-2">
                    <p>{{ \App\Models\Configuracion::obtener('kiosko_footer_ayuda', '¿Problemas para ingresar? Contacta a recepción') }}</p>
                </div>
                <div class="text-blue-300 text-xs opacity-75">
                    {{ \App\Models\Configuracion::obtener('kiosko_footer_version', 'Sistema de gestión Club Velocce v1.0') }}
                </div>
            </div>
        </div>

        <!-- Popup de mensajes -->
        @if($mensaje)
            <div 
                x-data="{ show: true }" 
                x-show="show" 
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 transform scale-90"
                x-transition:enter-end="opacity-100 transform scale-100"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 transform scale-100"
                x-transition:leave-end="opacity-0 transform scale-90"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="background-color: rgba(0, 0, 0, 0.5);"
            >
                <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-6 border-2 
                    {{ $tipo === 'success' ? 'border-green-300' : '' }}
                    {{ $tipo === 'error' ? 'border-red-300' : '' }}
                    {{ $tipo === 'warning' ? 'border-yellow-300' : '' }}
                ">
                    <div class="text-center">
                        <div class="mb-4">
                            @if($tipo === 'success')
                                <div class="w-16 h-16 mx-auto bg-green-100 rounded-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            @elseif($tipo === 'error')
                                <div class="w-16 h-16 mx-auto bg-red-100 rounded-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            @else
                                <div class="w-16 h-16 mx-auto bg-yellow-100 rounded-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        
                        <h3 class="text-xl font-bold mb-3 
                            {{ $tipo === 'success' ? 'text-green-800' : '' }}
                            {{ $tipo === 'error' ? 'text-red-800' : '' }}
                            {{ $tipo === 'warning' ? 'text-yellow-800' : '' }}
                        ">
                            @if($tipo === 'success') 
                                {{ \App\Models\Configuracion::obtener('kiosko_titulo_bienvenida', '¡Bienvenido!') }}
                            @elseif($tipo === 'error') 
                                {{ \App\Models\Configuracion::obtener('kiosko_titulo_error', 'Error') }}
                            @else 
                                {{ \App\Models\Configuracion::obtener('kiosko_titulo_aviso', 'Aviso') }}
                            @endif
                        </h3>
                        
                        <div class="whitespace-pre-line text-lg leading-relaxed font-medium 
                            {{ $tipo === 'success' ? 'text-green-800' : '' }}
                            {{ $tipo === 'error' ? 'text-red-800' : '' }}
                            {{ $tipo === 'warning' ? 'text-yellow-800' : '' }}
                        ">{!! nl2br(e($mensaje)) !!}</div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <style>
        @keyframes fade-in {
            from { 
                opacity: 0; 
                transform: translateY(20px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }
        .animate-fade-in {
            animation: fade-in 0.5s ease-out;
        }
        
        /* Asegurar que los estilos se apliquen */
        .bg-gradient-to-br {
            background: linear-gradient(to bottom right, rgb(30 58 138), #0889ff, rgb(67 56 202));
        }
        
        .backdrop-blur-sm {
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        /* Evitar scroll en toda la aplicación */
        html, body {
            overflow: hidden;
            height: 100vh;
        }
    </style>

    <script>
        document.addEventListener('livewire:init', () => {
            // Escuchar evento de auto-limpiar
            Livewire.on('auto-limpiar', () => {
                setTimeout(() => {
                    // Llamar al método de limpieza
                    @this.call('limpiarMensaje');
                }, 5000); // 5 segundos
            });
            
            // Escuchar cuando el documento se limpia
            Livewire.on('documento-limpiado', () => {
                setTimeout(() => {
                    const documentoInput = document.getElementById('documento');
                    if (documentoInput) {
                        documentoInput.value = '';
                        documentoInput.focus();
                    }
                }, 100);
            });
        });
        
        // Auto-focus después de cada actualización de Livewire
        document.addEventListener('livewire:updated', () => {
            setTimeout(() => {
                const documentoInput = document.getElementById('documento');
                if (documentoInput) {
                    documentoInput.focus();
                }
            }, 150);
        });
        
        // Focus inicial al cargar la página
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                const documentoInput = document.getElementById('documento');
                if (documentoInput) {
                    documentoInput.focus();
                }
            }, 100);
        });
    </script>
</div>
