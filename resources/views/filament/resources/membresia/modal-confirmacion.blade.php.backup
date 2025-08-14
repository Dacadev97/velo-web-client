<!-- Modal de Confirmación -->
<div 
    x-data="{ 
        show: false, 
        title: '', 
        message: '', 
        action: '', 
        recordId: null,
        loading: false
    }"
    x-on:open-modal.window="
        show = true; 
        title = $event.detail.title; 
        message = $event.detail.message; 
        action = $event.detail.action; 
        recordId = $event.detail.recordId;
    "
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
    style="display: none;"
>
    <!-- Overlay -->
    <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity"></div>
    
    <!-- Modal -->
    <div class="flex min-h-full items-center justify-center p-4">
        <div 
            x-show="show"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 transform scale-95"
            x-transition:enter-end="opacity-100 transform scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 transform scale-100"
            x-transition:leave-end="opacity-0 transform scale-95"
            class="relative w-full max-w-md transform overflow-hidden rounded-lg bg-white px-6 py-6 shadow-xl transition-all"
        >
            <!-- Icono -->
            <div class="flex items-center justify-center w-12 h-12 mx-auto mb-4 bg-orange-100 rounded-full">
                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 16.5c-.77.833.192 2.5 1.732 2.5z" />
                </svg>
            </div>

            <!-- Título -->
            <h3 class="text-lg font-medium text-gray-900 text-center mb-2" x-text="title"></h3>
            
            <!-- Mensaje -->
            <p class="text-sm text-gray-500 text-center mb-6" x-text="message"></p>

            <!-- Botones -->
            <div class="flex gap-3 justify-center">
                <button
                    type="button"
                    @click="show = false"
                    class="inline-flex justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2"
                    :disabled="loading"
                >
                    Cancelar
                </button>
                
                <button
                    type="button"
                    @click="
                        loading = true;
                        fetch('/membresia/' + recordId + '/' + action, {
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                window.Livewire.dispatch('refresh');
                                // Mostrar notificación de éxito usando FilamentPHP
                                window.dispatchEvent(new CustomEvent('banner-message', {
                                    detail: { 
                                        style: 'success', 
                                        message: data.message 
                                    }
                                }));
                            } else {
                                // Mostrar notificación de error
                                window.dispatchEvent(new CustomEvent('banner-message', {
                                    detail: { 
                                        style: 'danger', 
                                        message: data.message || 'Ocurrió un error'
                                    }
                                }));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            window.dispatchEvent(new CustomEvent('banner-message', {
                                detail: { 
                                    style: 'danger', 
                                    message: 'Ocurrió un error inesperado'
                                }
                            }));
                        })
                        .finally(() => {
                            loading = false;
                            show = false;
                        });
                    "
                    class="inline-flex justify-center rounded-md border border-transparent bg-orange-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 disabled:opacity-50"
                    :disabled="loading"
                >
                    <span x-show="!loading">Confirmar</span>
                    <span x-show="loading" class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Procesando...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
