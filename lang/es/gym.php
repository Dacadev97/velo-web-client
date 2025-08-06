<?php

return [
    // Navegación
    'navigation' => [
        'dashboard' => 'Tablero',
        'users' => 'Usuarios',
        'memberships' => 'Membresías',
        'membership_types' => 'Tipos de Membresía',
        'check_ins' => 'Ingresos',
        'family_groups' => 'Grupos Familiares',
        'freezes' => 'Congelaciones',
        'agreements' => 'Convenios',
        'alerts' => 'Mensajes de Alerta',
        'configuration' => 'Configuraciones',
        'reports' => 'Reportes',
    ],

    // Acciones comunes
    'actions' => [
        'create' => 'Crear',
        'edit' => 'Editar',
        'delete' => 'Eliminar',
        'save' => 'Guardar',
        'cancel' => 'Cancelar',
        'view' => 'Ver',
        'search' => 'Buscar',
        'filter' => 'Filtrar',
        'reset' => 'Restablecer',
        'export' => 'Exportar',
        'import' => 'Importar',
        'refresh' => 'Actualizar',
    ],

    // Estados
    'status' => [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
        'pending' => 'Pendiente',
        'approved' => 'Aprobado',
        'rejected' => 'Rechazado',
        'completed' => 'Completado',
        'cancelled' => 'Cancelado',
        'expired' => 'Vencido',
        'frozen' => 'Congelado',
        'suspended' => 'Suspendido',
    ],

    // Membresías
    'membership' => [
        'active' => 'Activa',
        'expired' => 'Vencida',
        'frozen' => 'Congelada',
        'suspended' => 'Suspendida',
        'days_remaining' => 'Días restantes',
        'expires_on' => 'Vence el',
        'no_active_membership' => 'Sin membresía activa',
    ],

    // Mensajes comunes
    'messages' => [
        'welcome' => 'Bienvenido',
        'goodbye' => 'Hasta luego',
        'success' => 'Operación exitosa',
        'error' => 'Ha ocurrido un error',
        'warning' => 'Advertencia',
        'info' => 'Información',
        'confirm' => 'Confirmar',
        'are_you_sure' => '¿Estás seguro?',
        'no_records_found' => 'No se encontraron registros',
        'loading' => 'Cargando...',
    ],

    // Campos comunes
    'fields' => [
        'name' => 'Nombre',
        'email' => 'Correo electrónico',
        'password' => 'Contraseña',
        'document' => 'Documento',
        'phone' => 'Teléfono',
        'address' => 'Dirección',
        'birth_date' => 'Fecha de nacimiento',
        'start_date' => 'Fecha de inicio',
        'end_date' => 'Fecha de fin',
        'amount_paid' => 'Valor pagado',
        'discount' => 'Descuento',
        'description' => 'Descripción',
        'notes' => 'Notas',
        'status' => 'Estado',
        'created_at' => 'Creado el',
        'updated_at' => 'Actualizado el',
    ],

    // Gimnasio específico
    'gym' => [
        'capacity' => 'Aforo',
        'current_capacity' => 'Aforo actual',
        'max_capacity' => 'Aforo máximo',
        'check_in' => 'Registro de ingreso',
        'check_in_time' => 'Hora de ingreso',
        'daily_check_in' => 'Ingreso del día',
        'already_checked_in' => 'Ya registró su ingreso hoy',
        'capacity_full' => 'Aforo máximo alcanzado',
        'membership_required' => 'Se requiere membresía activa',
        'welcome_message' => 'Bienvenido al Gimnasio Velocce',
    ],
];
