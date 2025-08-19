#!/bin/bash

# Script de configuración para desarrollo local

echo "🚀 Iniciando configuración de desarrollo..."

# Configurar variables de entorno para desarrollo
export APP_ENV=${APP_ENV:-local}
export APP_DEBUG=${APP_DEBUG:-true}
export CACHE_DRIVER=${CACHE_DRIVER:-file}
export SESSION_DRIVER=${SESSION_DRIVER:-file}
export QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}

# Configuración de base de datos SQLite para desarrollo
export DB_CONNECTION=${DB_CONNECTION:-sqlite}
export DB_DATABASE=${DB_DATABASE:-/var/www/html/database/database.sqlite}

echo "📊 Configuración de base de datos:"
echo "   - Tipo: $DB_CONNECTION"
echo "   - Archivo: $DB_DATABASE"

# Crear directorio de base de datos si no existe
mkdir -p /var/www/html/database

# Generar clave de aplicación si no existe
if [ -z "$APP_KEY" ]; then
    echo "🔑 Generando nueva clave de aplicación..."
    export APP_KEY=$(php artisan key:generate --show)
fi

# Ejecutar migraciones solo si la base de datos está vacía
if [ ! -f "$DB_DATABASE" ]; then
    echo "🗄️ Creando base de datos y ejecutando migraciones..."
    php artisan migrate --force
    php artisan db:seed --force
else
    echo "🗄️ Base de datos existe, ejecutando migraciones..."
    php artisan migrate --force
fi

# Configurar permisos
echo "🔐 Configurando permisos..."
chown -R www-data:www-data /var/www/html/storage
chown -R www-data:www-data /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/database
chmod -R 755 /var/www/html/storage
chmod -R 755 /var/www/html/bootstrap/cache
chmod -R 755 /var/www/html/database

echo "✅ Configuración de desarrollo completada. Iniciando servicios..."

# Iniciar supervisor
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
