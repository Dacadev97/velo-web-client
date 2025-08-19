#!/bin/bash

# Script de configuración de producción para Laravel en Cloud Run

echo "🚀 Iniciando configuración de producción..."

# Configurar variables de entorno por defecto si no están definidas
export APP_ENV=${APP_ENV:-production}
export APP_DEBUG=${APP_DEBUG:-false}
export CACHE_DRIVER=${CACHE_DRIVER:-file}
export SESSION_DRIVER=${SESSION_DRIVER:-file}
export QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}

# Configuración de base de datos PostgreSQL
export DB_CONNECTION=${DB_CONNECTION:-pgsql}
export DB_HOST=${DB_HOST:-localhost}
export DB_PORT=${DB_PORT:-5432}
export DB_DATABASE=${DB_DATABASE:-velo_web}
export DB_USERNAME=${DB_USERNAME:-postgres}
export DB_PASSWORD=${DB_PASSWORD:-postgres}

# Configurar APP_URL automáticamente si no está definida
if [ -z "$APP_URL" ]; then
    # Obtener la URL del servicio desde las variables de entorno de Cloud Run
    if [ -n "$K_SERVICE" ] && [ -n "$K_REVISION" ]; then
        export APP_URL="https://${K_SERVICE}-${K_REVISION}.run.app"
    fi
fi

echo "📊 Configuración de base de datos:"
echo "   - Host: $DB_HOST"
echo "   - Puerto: $DB_PORT"
echo "   - Base de datos: $DB_DATABASE"
echo "   - Usuario: $DB_USERNAME"

echo "🌐 URL de la aplicación: $APP_URL"

# Esperar a que PostgreSQL esté disponible (si es necesario)
if [ "$DB_HOST" != "localhost" ]; then
    echo "⏳ Esperando conexión a PostgreSQL..."
    while ! nc -z $DB_HOST $DB_PORT; do
        sleep 1
    done
    echo "✅ PostgreSQL está disponible"
fi

# Generar clave de aplicación si no existe
if [ -z "$APP_KEY" ]; then
    echo "🔑 Generando nueva clave de aplicación..."
    export APP_KEY=$(php artisan key:generate --show)
fi

# Ejecutar migraciones
echo "🗄️ Ejecutando migraciones..."
php artisan migrate --force

# Limpiar cachés
echo "🧹 Limpiando cachés..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Optimizar para producción
echo "⚡ Optimizando para producción..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Configurar permisos
echo "🔐 Configurando permisos..."
chown -R www-data:www-data /var/www/html/storage
chown -R www-data:www-data /var/www/html/bootstrap/cache
chmod -R 755 /var/www/html/storage
chmod -R 755 /var/www/html/bootstrap/cache

echo "✅ Configuración completada. Iniciando servicios..."

# Iniciar supervisor
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
