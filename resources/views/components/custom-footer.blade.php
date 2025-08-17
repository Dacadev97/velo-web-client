<!-- Footer personalizado -->
<footer class="fixed bottom-0 left-0 right-0 bg-gray-800 text-white text-center py-2 flex justify-center items-center z-40 w-full px-4 h-16 shadow-lg border-t border-gray-700" style="background-color: #1f2937 !important;">
    <div class="flex items-center">
        <p class="mr-2 whitespace-nowrap text-xs">
            &copy; {{ date('Y') }} desarrollado por
        </p>
        <img 
            src="{{ asset('images/logo-tdx.png') }}" 
            alt="Logo TDX" 
            class="h-16 w-auto cursor-pointer"
        />
    </div>
</footer>

<!-- Espacio para evitar que el contenido quede oculto detrás del footer -->
<div class="h-16"></div>
