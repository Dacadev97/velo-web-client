<div>
    <div class="h-screen bg-gradient-to-br from-blue-900 via-[#0889ff] to-indigo-900 fixed inset-0 overflow-hidden flex flex-col w-screen">
        <!-- Elementos decorativos de fondo -->
        <div class="absolute inset-0 bg-black bg-opacity-20"></div>
        <div class="absolute top-0 left-0 w-full h-full pointer-events-none">
            <div class="absolute top-2 left-2 w-4 h-4 sm:w-6 sm:h-6 md:w-8 md:h-8 bg-white bg-opacity-10 rounded-full blur-xl"></div>
            <div class="absolute top-8 right-2 w-3 h-3 sm:w-4 sm:h-4 md:w-6 md:h-6 bg-white bg-opacity-5 rounded-full blur-lg"></div>
            <div class="absolute bottom-2 left-1/4 w-4 h-4 sm:w-6 sm:h-6 md:w-8 md:h-8 bg-white bg-opacity-5 rounded-full blur-2xl"></div>
        </div>

        <div class="relative z-10 flex flex-col h-full p-1 sm:p-2 md:p-3" style="height: calc(100vh - 7rem); overflow: hidden;">
            <!-- Header compacto y adaptable -->
            <div class="text-center mb-0 sm:mb-1 md:mb-2 lg:mb-3 flex-shrink-0" style="max-height: 30vh;">
                <div class="mb-0 sm:mb-1">
                    <div class="inline-block p-1 sm:p-2 md:p-3 bg-white rounded-full shadow-lg" style="max-width: 90%;">
                        <img src="{{ asset('images/logo.png') }}" alt="Club Velocce Logo" class="w-8 h-8 sm:w-12 sm:h-12 md:w-16 md:h-16 lg:w-20 lg:h-20 xl:w-24 xl:h-24 object-contain" style="max-height: 15vh;">
                    </div>
                </div>
                <p class="text-blue-200 text-xs sm:text-sm md:text-base lg:text-lg font-medium">Sistema de Registro de Ingreso</p>
                <div class="mt-0 sm:mt-1 text-blue-300 text-xs sm:text-xs md:text-sm lg:text-base">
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
<div class="mt-0 sm:mt-1 text-blue-300 text-xs sm:text-sm md:text-base lg:text-lg xl:text-2xl font-semibold" x-data="{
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
            <div class="flex-1 flex items-center justify-center px-1 sm:px-2 md:px-3 min-h-0 overflow-hidden">
                    <div class="w-full max-w-xs sm:max-w-sm md:max-w-md lg:max-w-lg xl:max-w-xl" style="max-height: 100%;">
                    <div class="bg-white bg-opacity-95 backdrop-blur-sm rounded-lg sm:rounded-xl md:rounded-2xl shadow-2xl p-2 sm:p-3 md:p-4 border border-white border-opacity-20">
                        <form wire:submit.prevent="registrarIngreso" class="space-y-2 sm:space-y-3 md:space-y-4">
                            <div class="text-center mb-1 sm:mb-2 md:mb-3">
                                <h2 class="text-sm sm:text-base md:text-lg lg:text-lg font-bold text-gray-800 mb-0 sm:mb-1">Registra tu Ingreso</h2>
                                <p class="text-gray-600 text-xs sm:text-xs md:text-sm">Ingresa tu número de documento</p>
                            </div>

                            <div>
                                <input 
                                    type="text" 
                                    id="documento"
                                    wire:model="documento"
                                    wire:keydown.enter="registrarIngreso"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    class="w-full px-2 sm:px-3 md:px-4 py-1 sm:py-2 md:py-3 text-sm sm:text-base md:text-lg border-2 border-gray-300 rounded-lg sm:rounded-xl focus:ring-4 focus:ring-[#0889ff] focus:border-[#0889ff] text-center font-mono bg-gray-50 transition-all duration-300 hover:bg-white"
                                    placeholder="12345678"
                                    autofocus
                                    maxlength="20"
                                >
                                @error('documento') 
                                    <p class="mt-1 text-red-600 text-xs sm:text-sm md:text-base text-center animate-pulse">{{ $message }}</p>
                                @enderror
                            </div>

                            <button 
                                type="submit"
                                class="w-full bg-gradient-to-r from-[#0889ff] to-[#0677e0] hover:from-[#0677e0] hover:to-[#0565c4] text-white font-bold py-1 sm:py-2 md:py-3 px-2 sm:px-3 md:px-4 rounded-lg sm:rounded-xl text-sm sm:text-base md:text-lg transition-all duration-300 shadow-lg transform hover:scale-105 hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-[#0889ff] focus:ring-opacity-50"
                                wire:loading.attr="disabled"
                                wire:loading.class="opacity-50 cursor-not-allowed transform-none"
                            >
                                <span wire:loading.remove class="flex items-center justify-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 lg:w-6 lg:h-6 mr-1 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Registrar Ingreso</span>
                                    <span class="sm:hidden">Registrar</span>
                                </span>
                                <span wire:loading class="flex items-center justify-center">
                                    <svg class="animate-spin w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 lg:w-6 lg:h-6 mr-1 sm:mr-2" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Procesando...</span>
                                    <span class="sm:hidden">...</span>
                                </span>
                            </button>
                        </form>
                        
                        <!-- Botón para ingreso ocasional -->
                        <div class="mt-1 sm:mt-2 md:mt-3 pt-1 sm:pt-2 md:pt-3 border-t border-gray-200">
                            <button 
                                type="button"
                                wire:click="abrirModalIngresoOcasional"
                                class="w-full bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold py-1 sm:py-2 md:py-3 px-2 sm:px-3 md:px-4 rounded-lg sm:rounded-xl transition-all duration-300 text-xs sm:text-sm md:text-base shadow-lg transform hover:scale-105 hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-orange-500 focus:ring-opacity-50"
                            >
                                <span class="flex items-center justify-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 lg:w-6 lg:h-6 mr-1 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Ingreso Ocasional</span>
                                    <span class="sm:hidden">Ocasional</span>
                                </span>
                            </button>
                            <p class="text-center text-gray-500 text-xs sm:text-xs md:text-sm mt-0 sm:mt-1">
                                Para usuarios que pagan por día
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer kiosko (mini-footer) -->
            <div class="text-center py-0 sm:py-0 flex-shrink-0 bg-gradient-to-br from-blue-900 via-[#0889ff] to-indigo-900" style="height: 3rem; position: fixed; bottom: 4rem; left: 0; right: 0; z-index: 20; box-shadow: 0 -2px 10px rgba(0,0,0,0.3);">
                <div class="text-blue-200 text-xs flex flex-col justify-center h-full">
                    <p class="mb-0">{{ \App\Models\Configuracion::obtener('kiosko_footer_ayuda', '¿Problemas para ingresar? Contacta a recepción') }}</p>
                    <div class="text-blue-300 text-xs opacity-75">
                        {{ \App\Models\Configuracion::obtener('kiosko_footer_version', 'Sistema de gestión Club Velocce v1.0') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Popup de mensajes -->
        @if($mensaje)
            <div 
                x-data="{ 
                    show: true,
                    mensaje: @js($mensaje),
                    tipoMensaje: @js($tipo),
                    messageId: @js('msg-'.time().'-'.rand(1000,9999)),  // ID único mejorado para evitar colisiones
                }" 
                x-show="show" 
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 transform scale-90"
                x-transition:enter-end="opacity-100 transform scale-100"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 transform scale-100"
                x-transition:leave-end="opacity-0 transform scale-90"
                class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-3 md:p-4 lg:p-6"
                style="background-color: rgba(0, 0, 0, 0.5);"
                x-init="
                    // Registrar ID en variable global para seguimiento
                    if (!window._kioskoMessages) window._kioskoMessages = {};
                    window._kioskoMessages[messageId] = true;
                    
                    // Cuando mensaje cambia, actualizar visibilidad
                    $watch('mensaje', value => { 
                        if (!value) show = false; 
                    });
                    
                    // Logging para debug
                    if (window.kioskoSystem && window.kioskoSystem.debugMode) {
                        console.log('[PopupMensaje] Inicializado con ID:', messageId, 'tipo:', tipoMensaje);
                    }
                "
            >
                <div class="w-full max-w-xs sm:max-w-sm md:max-w-md lg:max-w-lg xl:max-w-xl bg-white rounded-lg sm:rounded-xl md:rounded-2xl shadow-2xl p-3 sm:p-4 md:p-6 lg:p-8 border-2 
                    {{ $tipo === 'success' ? 'border-green-300' : '' }}
                    {{ $tipo === 'error' ? 'border-red-300' : '' }}
                    {{ $tipo === 'warning' ? 'border-yellow-300' : '' }}
                ">
                    <div class="text-center">
                        <div class="mb-2 sm:mb-3 md:mb-4 lg:mb-6">
                            @if($tipo === 'success')
                                <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 lg:w-16 lg:h-16 mx-auto bg-green-100 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 lg:w-8 lg:h-8 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            @elseif($tipo === 'error')
                                <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 lg:w-16 lg:h-16 mx-auto bg-red-100 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 lg:w-8 lg:h-8 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            @else
                                <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 lg:w-16 lg:h-16 mx-auto bg-yellow-100 rounded-full flex items-center justify-center">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 lg:w-8 lg:h-8 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        
                        <h3 class="text-base sm:text-lg md:text-xl lg:text-2xl xl:text-3xl font-bold mb-1 sm:mb-2 md:mb-3 lg:mb-4 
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
                        
                        <div class="whitespace-pre-line text-xs sm:text-sm md:text-base lg:text-lg leading-relaxed font-medium 
                            {{ $tipo === 'success' ? 'text-green-800' : '' }}
                            {{ $tipo === 'error' ? 'text-red-800' : '' }}
                            {{ $tipo === 'warning' ? 'text-yellow-800' : '' }}
                        ">{!! nl2br(e($mensaje)) !!}</div>
                        
                        <!-- Botón de confirmación para hacer más evidente la acción -->
                        <div class="mt-4 sm:mt-6 md:mt-8 lg:mt-10">
                            <button 
                                type="button" 
                                @click="
                                    show = false; 
                                    if (window.kioskoSystem) {
                                        window.kioskoSystem.log('Botón Entendido presionado, ID:', messageId);
                                        window.kioskoSystem.resetCompleto();
                                    }
                                    $wire.limpiarMensaje();
                                    // Pequeño delay para asegurar que todo se ha limpiado
                                    setTimeout(() => {
                                        if (window.kioskoSystem) window.kioskoSystem.resetCompleto();
                                        document.getElementById('documento').focus();
                                    }, 50);
                                "
                                class="px-4 sm:px-6 md:px-8 py-2 sm:py-3 md:py-4 rounded-lg sm:rounded-xl 
                                    {{ $tipo === 'success' ? 'bg-green-600 hover:bg-green-700' : '' }}
                                    {{ $tipo === 'error' ? 'bg-red-600 hover:bg-red-700' : '' }}
                                    {{ $tipo === 'warning' ? 'bg-yellow-600 hover:bg-yellow-700' : '' }}
                                    text-white font-bold text-xs sm:text-sm md:text-base lg:text-lg
                                    shadow-lg transform hover:scale-105 transition duration-300"
                            >
                                Entendido
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Modal de Ingreso Ocasional -->
        @if($showModalIngresoOcasional)
            <div 
                x-data="{ show: true }" 
                x-show="show" 
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-3 md:p-4 lg:p-6"
                style="background-color: rgba(0, 0, 0, 0.5);"
            >
                <div 
                    x-show="show"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 transform scale-100"
                    x-transition:leave-end="opacity-0 transform scale-95"
                    class="w-full max-w-xs sm:max-w-sm md:max-w-md lg:max-w-lg xl:max-w-xl bg-white rounded-lg sm:rounded-xl md:rounded-2xl shadow-2xl p-3 sm:p-4 md:p-6 lg:p-8 border-2 border-orange-300"
                >
                    <div class="text-center mb-3 sm:mb-4 md:mb-5 lg:mb-6">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 lg:w-16 lg:h-16 mx-auto bg-orange-100 rounded-full flex items-center justify-center mb-2 sm:mb-3">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 lg:w-8 lg:h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <h3 class="text-base sm:text-lg md:text-xl lg:text-2xl xl:text-3xl font-bold text-gray-800 mb-1">Ingreso Ocasional</h3>
                        <p class="text-gray-600 text-xs sm:text-sm md:text-base lg:text-lg">Registra un usuario que paga por día</p>
                    </div>

                    <form wire:submit.prevent="registrarIngresoOcasional" class="space-y-2 sm:space-y-3 md:space-y-4 lg:space-y-6">
                        <div>
                            <label for="nombreOcasional" class="block text-xs sm:text-sm md:text-base lg:text-lg font-medium text-gray-700 mb-1">Nombre Completo</label>
                            <input 
                                type="text" 
                                id="nombreOcasional"
                                wire:model="nombreOcasional"
                                class="w-full px-2 sm:px-3 md:px-4 lg:px-6 py-2 sm:py-3 md:py-4 lg:py-5 border-2 border-gray-300 rounded-lg sm:rounded-xl focus:ring-4 focus:ring-orange-500 focus:border-orange-500 text-center font-medium text-xs sm:text-sm md:text-base lg:text-lg transition-all duration-300"
                                placeholder="Juan Pérez"
                                autofocus
                            >
                            @error('nombreOcasional') 
                                <p class="mt-1 text-red-600 text-xs sm:text-sm text-center">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="documentoOcasional" class="block text-xs sm:text-sm md:text-base lg:text-lg font-medium text-gray-700 mb-1">Documento (Opcional)</label>
                            <input 
                                type="text" 
                                id="documentoOcasional"
                                wire:model="documentoOcasional"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                class="w-full px-2 sm:px-3 md:px-4 lg:px-6 py-2 sm:py-3 md:py-4 lg:py-5 border-2 border-gray-300 rounded-lg sm:rounded-xl focus:ring-4 focus:ring-orange-500 focus:border-orange-500 text-center font-mono text-xs sm:text-sm md:text-base lg:text-lg transition-all duration-300"
                                placeholder="12345678 (opcional)"
                            >
                            @error('documentoOcasional') 
                                <p class="mt-1 text-red-600 text-xs sm:text-sm text-center">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="valorIngresoOcasional" class="block text-xs sm:text-sm md:text-base lg:text-lg font-medium text-gray-700 mb-1">Valor a Pagar</label>
                            <div class="relative">
                                <span class="absolute left-2 sm:left-3 md:left-4 lg:left-6 top-1/2 transform -translate-y-1/2 text-gray-500 font-bold text-xs sm:text-sm md:text-base lg:text-lg">$</span>
                                <input 
                                    type="number" 
                                    id="valorIngresoOcasional"
                                    wire:model="valorIngresoOcasional"
                                    class="w-full pl-4 sm:pl-6 md:pl-8 lg:pl-12 pr-2 sm:pr-3 md:pr-4 lg:pr-6 py-2 sm:py-3 md:py-4 lg:py-5 border-2 border-gray-300 rounded-lg sm:rounded-xl focus:ring-4 focus:ring-orange-500 focus:border-orange-500 text-center font-mono text-xs sm:text-sm md:text-base lg:text-lg transition-all duration-300"
                                    placeholder="15000"
                                    min="0"
                                    step="100"
                                >
                            </div>
                            @error('valorIngresoOcasional') 
                                <p class="mt-1 text-red-600 text-xs sm:text-sm text-center">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex space-x-2 sm:space-x-3 md:space-x-4 pt-2 sm:pt-3 md:pt-4 lg:pt-6">
                            <button 
                                type="button"
                                wire:click="cerrarModalIngresoOcasional"
                                class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 sm:py-3 md:py-4 lg:py-5 px-2 sm:px-3 md:px-4 lg:px-6 rounded-lg sm:rounded-xl transition-all duration-300 text-xs sm:text-sm md:text-base lg:text-lg"
                            >
                                Cancelar
                            </button>
                            <button 
                                type="submit"
                                class="flex-1 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold py-2 sm:py-3 md:py-4 lg:py-5 px-2 sm:px-3 md:px-4 lg:px-6 rounded-lg sm:rounded-xl transition-all duration-300 shadow-lg transform hover:scale-105 text-xs sm:text-sm md:text-base lg:text-lg"
                                wire:loading.attr="disabled"
                                wire:loading.class="opacity-50 cursor-not-allowed transform-none"
                            >
                                <span wire:loading.remove>Registrar</span>
                                <span wire:loading>Procesando...</span>
                            </button>
                        </div>
                    </form>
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
            height: 100dvh;
            margin: 0;
            padding: 0;
        }

        /* Asegurar que el contenedor principal use toda la altura disponible */
        .h-screen {
            height: 100vh;
            height: 100dvh;
        }

        /* Optimizar para pantallas muy pequeñas */
        @media (max-height: 500px) {
            .text-xs { font-size: 0.75rem; }
            .text-sm { font-size: 0.875rem; }
            .text-base { font-size: 1rem; }
            .text-lg { font-size: 1.125rem; }
            .text-xl { font-size: 1.25rem; }
            .text-2xl { font-size: 1.5rem; }
            .text-3xl { font-size: 1.875rem; }
            .text-4xl { font-size: 2.25rem; }
            
            .p-1 { padding: 0.25rem; }
            .p-2 { padding: 0.5rem; }
            .p-3 { padding: 0.75rem; }
            .p-4 { padding: 1rem; }
            .p-5 { padding: 1.25rem; }
            .p-6 { padding: 1.5rem; }
            
            .py-1 { padding-top: 0.25rem; padding-bottom: 0.25rem; }
            .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
            .py-3 { padding-top: 0.75rem; padding-bottom: 0.75rem; }
            .py-4 { padding-top: 1rem; padding-bottom: 1rem; }
            .py-5 { padding-top: 1.25rem; padding-bottom: 1.25rem; }
            .py-6 { padding-top: 1.5rem; padding-bottom: 1.5rem; }
            
            .px-1 { padding-left: 0.25rem; padding-right: 0.25rem; }
            .px-2 { padding-left: 0.5rem; padding-right: 0.5rem; }
            .px-3 { padding-left: 0.75rem; padding-right: 0.75rem; }
            .px-4 { padding-left: 1rem; padding-right: 1rem; }
            .px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
            
            .mb-1 { margin-bottom: 0.25rem; }
            .mb-2 { margin-bottom: 0.5rem; }
            .mb-3 { margin-bottom: 0.75rem; }
            .mb-4 { margin-bottom: 1rem; }
            .mb-5 { margin-bottom: 1.25rem; }
            .mb-6 { margin-bottom: 1.5rem; }
            
            .mt-1 { margin-top: 0.25rem; }
            .mt-2 { margin-top: 0.5rem; }
            .mt-3 { margin-top: 0.75rem; }
            .mt-4 { margin-top: 1rem; }
            .mt-5 { margin-top: 1.25rem; }
            .mt-6 { margin-top: 1.5rem; }
            
            .w-6 { width: 1.5rem; }
            .w-8 { width: 2rem; }
            .w-10 { width: 2.5rem; }
            .w-12 { width: 3rem; }
            .w-14 { width: 3.5rem; }
            .w-16 { width: 4rem; }
            .w-20 { width: 5rem; }
            .w-24 { width: 6rem; }
            .w-28 { width: 7rem; }
            
            .h-6 { height: 1.5rem; }
            .h-8 { height: 2rem; }
            .h-10 { height: 2.5rem; }
            .h-12 { height: 3rem; }
            .h-14 { height: 3.5rem; }
            .h-16 { height: 4rem; }
            .h-20 { height: 5rem; }
            .h-24 { height: 6rem; }
            .h-28 { height: 7rem; }
            
            .max-w-xs { max-width: 20rem; }
            .max-w-sm { max-width: 24rem; }
            .max-w-md { max-width: 28rem; }
            .max-w-lg { max-width: 32rem; }
            .max-w-xl { max-width: 36rem; }
            .max-w-2xl { max-width: 42rem; }
            
            .rounded-lg { border-radius: 0.5rem; }
            .rounded-xl { border-radius: 0.75rem; }
            .rounded-2xl { border-radius: 1rem; }
            
            .space-y-1 > * + * { margin-top: 0.25rem; }
            .space-y-2 > * + * { margin-top: 0.5rem; }
            .space-y-3 > * + * { margin-top: 0.75rem; }
            .space-y-4 > * + * { margin-top: 1rem; }
            .space-y-5 > * + * { margin-top: 1.25rem; }
            .space-y-6 > * + * { margin-top: 1.5rem; }
            
            .space-x-1 > * + * { margin-left: 0.25rem; }
            .space-x-2 > * + * { margin-left: 0.5rem; }
            .space-x-3 > * + * { margin-left: 0.75rem; }
            .space-x-4 > * + * { margin-left: 1rem; }
            
            .mr-1 { margin-right: 0.25rem; }
            .mr-2 { margin-right: 0.5rem; }
            .mr-3 { margin-right: 0.75rem; }
            
            .left-1 { left: 0.25rem; }
            .left-2 { left: 0.5rem; }
            .left-3 { left: 0.75rem; }
            .left-4 { left: 1rem; }
            .left-6 { left: 1.5rem; }
            .left-8 { left: 2rem; }
            
            .pl-4 { padding-left: 1rem; }
            .pl-6 { padding-left: 1.5rem; }
            .pl-8 { padding-left: 2rem; }
            .pl-12 { padding-left: 3rem; }
            
            .pr-2 { padding-right: 0.5rem; }
            .pr-3 { padding-right: 0.75rem; }
            .pr-4 { padding-right: 1rem; }
            .pr-6 { padding-right: 1.5rem; }
            
            .inline { display: inline; }
            .hidden { display: none; }
        }

        /* Optimizar para pantallas muy anchas */
        @media (min-width: 1920px) {
            .max-w-xl { max-width: 36rem; }
            .max-w-2xl { max-width: 42rem; }
        }

        /* Asegurar que el contenido se ajuste perfectamente */
        .flex-1 {
            flex: 1 1 0%;
            min-height: 0;
        }

        .min-h-0 {
            min-height: 0;
        }

        /* Ajustes específicos para diferentes tamaños de pantalla */
        @media (max-height: 600px) {
            .h-full[style*="height"] {
                height: calc(100vh - 6rem) !important;
            }
            img[style*="max-height"] {
                max-height: 10vh !important;
            }
            .flex-shrink-0[style*="max-height"] {
                max-height: 25vh !important;
            }
        }

        @media (max-height: 500px) {
            .h-full[style*="height"] {
                height: calc(100vh - 5rem) !important;
            }
            img[style*="max-height"] {
                max-height: 8vh !important;
            }
            .flex-shrink-0[style*="max-height"] {
                max-height: 20vh !important;
            }
            .text-center.mb-1 p, .text-center.mb-1 div {
                margin-top: 0 !important;
                margin-bottom: 0 !important;
            }
        }

        @media (max-height: 400px) {
            .h-full[style*="height"] {
                height: calc(100vh - 4rem) !important;
            }
            img[style*="max-height"] {
                max-height: 6vh !important;
            }
            .flex-shrink-0[style*="max-height"] {
                max-height: 15vh !important;
            }
            .text-center.mb-1 p, .text-center.mb-1 div {
                font-size: 0.7rem !important;
            }
        }

        /* Asegurar que el footer siempre esté visible */
        .flex-shrink-0 {
            flex-shrink: 0;
        }

        /* Prevenir overflow en el contenedor principal */
        .overflow-hidden {
            overflow: hidden;
        }

        /* Asegurar que el contenedor principal use toda la altura disponible */
        .h-full[style*="height:"] {
            height: 100vh !important;
            height: 100dvh !important;
        }
        
        /* Asegurarse de que no haya scroll */
        html, body {
            overflow: hidden;
            height: 100%;
            position: fixed;
            width: 100%;
            max-width: 100%;
            max-height: 100%;
        }

        /* Asegurar que el footer siempre esté visible */
        .flex-shrink-0[style*="min-height"] {
            flex-shrink: 0 !important;
            position: fixed !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 20 !important;
        }

        /* Asegurar que el contenido del formulario no se desborde */
        .flex-1[style*="max-height"] {
            overflow: hidden;
        }
    </style>

    <script>
        // Sistema de mensajes del kiosko
        window.kioskoSystem = {
            // Mapa de timeouts activos
            timeouts: {},
            
            // Estado de mensajes
            messageState: null,
            
            // Último ID de mensaje
            lastMessageId: null,
            
            // Variable para debug
            debugMode: false,
            
            // Inicializar sistema
            init: function() {
                this.log('Inicializando sistema de mensajes del kiosko');
                
                // Establecer mensaje en null al inicio
                this.messageState = null;
                this.lastMessageId = null;
                
                // Limpiar todos los timeouts pendientes
                Object.keys(this.timeouts).forEach(key => {
                    clearTimeout(this.timeouts[key]);
                });
                this.timeouts = {};
            },
            
            // Función de log
            log: function(...args) {
                if (this.debugMode) {
                    console.log('[KioskoSystem]', ...args);
                }
            },
            
            // Reset completo del sistema
            resetCompleto: function() {
                this.log('Reset completo del sistema');
                this.cancelCleanup();
                this.messageState = null;
                this.lastMessageId = null;
                
                // Limpiar todos los timeouts
                Object.keys(this.timeouts).forEach(key => {
                    clearTimeout(this.timeouts[key]);
                });
                this.timeouts = {};
                
                // Notificar al componente Livewire
                if (window.Livewire) {
                    window.Livewire.dispatch('kiosko:mensaje-limpiado');
                }
            },
            
            // Registrar un mensaje nuevo
            setMessage: function(type, text, messageId = null, delay = 8000) {
                this.log(`Estableciendo mensaje tipo: ${type}, id: ${messageId || 'no-id'}`);
                this.log(`Contenido: ${text ? text.substring(0, 30) + '...' : 'vacío'}`);
                
                // Guardar ID de mensaje para evitar duplicados
                if (messageId && messageId === this.lastMessageId) {
                    this.log('Mensaje duplicado detectado, ignorando');
                    return;
                }
                
                // Cancelar cualquier limpieza pendiente
                this.cancelCleanup();
                
                // Guardar el nuevo estado y ID
                this.messageState = { type, text };
                this.lastMessageId = messageId;
                
                // Programar limpieza automática si se especifica delay
                if (delay > 0) {
                    this.log(`Programando limpieza automática en ${delay}ms`);
                    this.timeouts.cleanup = setTimeout(() => {
                        this.cleanup();
                    }, delay);
                }
            },
            
            // Cancelar limpieza programada
            cancelCleanup: function() {
                if (this.timeouts.cleanup) {
                    this.log('Cancelando limpieza programada');
                    clearTimeout(this.timeouts.cleanup);
                    delete this.timeouts.cleanup;
                }
            },
            
            // Limpiar estado de mensajes
            cleanup: function() {
                this.log('Ejecutando limpieza de mensaje');
                this.cancelCleanup();
                this.messageState = null;
                
                // Notificar al componente Livewire
                if (window.Livewire) {
                    window.Livewire.dispatch('kiosko:mensaje-limpiado');
                }
            }
        };
        
        // Inicializar al cargar la página
        document.addEventListener('DOMContentLoaded', () => {
            window.kioskoSystem.init();
            
            // Focus inicial
            setTimeout(() => {
                const documentoInput = document.getElementById('documento');
                if (documentoInput) {
                    documentoInput.focus();
                }
            }, 100);
        });
        
        document.addEventListener('livewire:init', () => {
            // Evento de auto-limpiar
            Livewire.on('auto-limpiar', () => {
                window.kioskoSystem.log('Recibido evento auto-limpiar');
                // Programar limpieza automática
                window.kioskoSystem.setMessage('', '', 'auto-' + Date.now(), 8000);
            });
            
            // Evento de documento limpiado
            Livewire.on('documento-limpiado', () => {
                window.kioskoSystem.log('Recibido evento documento-limpiado');
                setTimeout(() => {
                    const documentoInput = document.getElementById('documento');
                    if (documentoInput) {
                        documentoInput.value = '';
                        documentoInput.focus();
                    }
                }, 100);
            });
            
            // Evento de estado limpiado
            Livewire.on('estado-limpiado', () => {
                window.kioskoSystem.log('Recibido evento estado-limpiado');
                window.kioskoSystem.cleanup();
            });
            
            // Evento de reset completo UI
            Livewire.on('reset-completo-ui', () => {
                window.kioskoSystem.log('Recibido evento reset-completo-ui');
                window.kioskoSystem.resetCompleto();
            });
            
            // Evento de mensaje mostrado
            Livewire.on('mensaje-mostrado', (data) => {
                const { tipo, mensaje, id = null } = data;
                window.kioskoSystem.log('Mensaje mostrado:', tipo, id, mensaje.substring(0, 20) + '...');
                window.kioskoSystem.setMessage(tipo, mensaje, id);
            });
        });
        
        // Mantener el foco en el campo de documento después de actualizaciones
        document.addEventListener('livewire:updated', () => {
            setTimeout(() => {
                const documentoInput = document.getElementById('documento');
                if (documentoInput) {
                    documentoInput.focus();
                }
            }, 150);
        });
    </script>
</div>
