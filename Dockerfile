FROM php:8.1-fpm

# Instalar dependencias del sistema
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    nginx \
    supervisor \
    libpq-dev \
    libicu-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Establecer directorio de trabajo
WORKDIR /var/www/html

# Copiar composer.json y composer.lock primero para cache
COPY composer.json composer.lock ./

# Instalar dependencias de PHP
RUN COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts

# Copiar toda la aplicación
COPY . .

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# Generar autoloader optimizado
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

# Copiar configuración de Nginx
COPY docker/nginx.conf /etc/nginx/sites-available/default

# Copiar configuración de Supervisor
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Script de inicio optimizado para Cloud Run
RUN echo '#!/bin/bash\n\
    echo "🚀 Iniciando aplicación Laravel..."\n\
    \n\
    # Configurar variables por defecto\n\
    export APP_ENV=${APP_ENV:-production}\n\
    export APP_DEBUG=${APP_DEBUG:-false}\n\
    export DB_CONNECTION=${DB_CONNECTION:-pgsql}\n\
    export CACHE_DRIVER=${CACHE_DRIVER:-file}\n\
    export SESSION_DRIVER=${SESSION_DRIVER:-file}\n\
    export QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}\n\
    \n\
    # Generar clave dinámicamente si no existe\n\
    if [ -z "$APP_KEY" ]; then\n\
    echo "🔑 Generando nueva APP_KEY..."\n\
    export APP_KEY=$(php artisan key:generate --show)\n\
    echo "APP_KEY generada: ${APP_KEY:0:20}..."\n\
    fi\n\
    \n\
    # Ejecutar migraciones solo si la base de datos está disponible\n\
    echo "🗄️ Verificando conexión a base de datos..."\n\
    if php artisan migrate:status > /dev/null 2>&1; then\n\
    echo "✅ Base de datos conectada, ejecutando migraciones..."\n\
    php artisan migrate --force\n\
    else\n\
    echo "⚠️ No se pudo conectar a la base de datos, saltando migraciones"\n\
    fi\n\
    \n\
    # Limpiar y optimizar cachés\n\
    echo "🧹 Limpiando cachés..."\n\
    php artisan config:clear\n\
    php artisan cache:clear\n\
    php artisan view:clear\n\
    php artisan route:clear\n\
    \n\
    # Optimizar para producción\n\
    if [ "$APP_ENV" = "production" ]; then\n\
    echo "⚡ Optimizando para producción..."\n\
    php artisan config:cache\n\
    php artisan route:cache\n\
    php artisan view:cache\n\
    fi\n\
    \n\
    # Configurar permisos\n\
    chown -R www-data:www-data /var/www/html/storage\n\
    chown -R www-data:www-data /var/www/html/bootstrap/cache\n\
    chmod -R 755 /var/www/html/storage\n\
    chmod -R 755 /var/www/html/bootstrap/cache\n\
    \n\
    echo "✅ Aplicación lista para servir"\n\
    exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf\n\
    ' > /usr/local/bin/startup.sh && chmod +x /usr/local/bin/startup.sh

# Exponer puerto
EXPOSE 80

# Comando de inicio
CMD ["/usr/local/bin/startup.sh"]
