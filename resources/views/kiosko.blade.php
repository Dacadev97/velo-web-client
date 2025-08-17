<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kiosko - Club Velocce</title>
    @livewireStyles
    
    <!-- Override de console antes de cargar cualquier script -->
    <script>
        // Guardar referencias originales
        window._originalWarn = console.warn;
        window._originalLog = console.log;
        
        // Override inmediato de console.warn
        console.warn = function(...args) {
            const message = String(args[0] || '');
            // Filtrar warnings específicos
            if (message.includes('cdn.tailwindcss.com') || 
                message.includes('should not be used in production') ||
                message.includes('Tailwind CSS')) {
                return;
            }
            window._originalWarn.apply(console, args);
        };
        
        // Override de console.log para Alpine
        console.log = function(...args) {
            const message = String(args[0] || '');
            if (message.includes('Alpine ya está cargado')) {
                return;
            }
            window._originalLog.apply(console, args);
        };
    </script>
    
    <!-- Cargar Tailwind después del override -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
        /* Estilos específicos para el kiosko */
        html, body {
            overflow: hidden;
            height: 100vh;
        }
        
        /* Animaciones personalizadas */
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
    </style>
</head>
<body>
    <livewire:registro-kiosko />
    
    <!-- Footer personalizado -->
    <x-custom-footer />
    
    @livewireScripts
    @filamentScripts
</body>
</html>
