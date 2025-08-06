<div class="p-4 text-center">
    <div class="flex items-center justify-center w-12 h-12 mx-auto mb-4 bg-orange-100 rounded-full">
        <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.314 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
    </div>
    <p class="text-sm text-gray-600">
        ¿Estás seguro de que deseas congelar la membresía de 
        <strong>{{ $record->usuario->nombre ?? 'este usuario' }}</strong>?
    </p>
</div>
