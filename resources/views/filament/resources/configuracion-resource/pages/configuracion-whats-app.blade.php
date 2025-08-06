<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}
        
        <div class="mt-6 flex gap-3">
            <x-filament::button 
                wire:click="save" 
                type="submit"
                color="primary">
                Guardar Configuraciones
            </x-filament::button>
            
            <x-filament::button 
                wire:click="sendTestMessage" 
                color="warning"
                wire:confirm="¿Deseas enviar un mensaje de prueba? Se enviará a tu número de teléfono si está configurado.">
                Enviar Mensaje de Prueba
            </x-filament::button>
        </div>
    </form>
    
    <x-filament-actions::modals />
</x-filament-panels::page>
