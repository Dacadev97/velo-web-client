<style>
    /* Hacer el navbar más alto para acomodar el logo */
    .fi-sidebar-nav .fi-sidebar-nav-header {
        min-height: 6rem !important;
        padding: 1rem !important;
        display: flex !important;
        align-items: center !important;
    }
    
    .fi-topbar {
        min-height: 6rem !important;
        padding: 0.75rem 1rem !important;
        display: flex !important;
        align-items: center !important;
    }
    
    /* Estilos para el logo en el sidebar */
    .fi-sidebar-nav .fi-sidebar-nav-header .fi-brand {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    
    .fi-sidebar-nav .fi-sidebar-nav-header .fi-brand::before {
        content: '' !important;
        display: inline-block !important;
        width: 32px !important;
        height: 32px !important;
        background-image: url('{{ asset('images/logo.png') }}') !important;
        background-size: contain !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        flex-shrink: 0 !important;
    }
    
    /* Estilos para el logo en el topbar */
    .fi-topbar .fi-brand {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    
    .fi-topbar .fi-brand::before {
        content: '' !important;
        display: inline-block !important;
        width: 28px !important;
        height: 28px !important;
        background-image: url('{{ asset('images/logo.png') }}') !important;
        background-size: contain !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        flex-shrink: 0 !important;
    }
    
    /* Para todos los elementos que tengan la clase brand */
    .fi-brand {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    
    .fi-brand::before {
        content: '' !important;
        display: inline-block !important;
        width: 28px !important;
        height: 28px !important;
        background-image: url('{{ asset('images/logo.png') }}') !important;
        background-size: contain !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        flex-shrink: 0 !important;
    }
</style>
