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
    wget \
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

# Crear directorio para assets
RUN mkdir -p /var/www/html/public/vendor

# Copiar configuración de Nginx
COPY docker/nginx.conf /etc/nginx/sites-available/default

# Copiar configuración de Supervisor
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Configurar PHP para exponer errores y no limpiar env
RUN { \
    echo 'display_errors = On'; \
    echo 'log_errors = On'; \
    echo 'error_log = /dev/stderr'; \
    echo 'cgi.fix_pathinfo=0'; \
    echo 'variables_order = "EGPCS"'; \
    echo 'clear_env = no'; \
    } > /usr/local/etc/php/conf.d/zz-cloudrun.ini

# Script de inicio simplificado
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
    # Intentar conectar a la base de datos con retry\n\
    echo "🗄️ Verificando conexión a base de datos..."\n\
    MAX_RETRIES=10\n\
    RETRY_COUNT=0\n\
    \n\
    while [ $RETRY_COUNT -lt $MAX_RETRIES ]; do\n\
    echo "🔍 Intento $((RETRY_COUNT + 1))/$MAX_RETRIES: Probando conexión..."\n\
    \n\
    # Probar conexión directa con PDO - pasando variables explícitamente\n\
    if php -r "\n\
    \$host = getenv(\"DB_HOST\");\n\
    \$port = getenv(\"DB_PORT\");\n\
    \$database = getenv(\"DB_DATABASE\");\n\
    \$username = getenv(\"DB_USERNAME\");\n\
    \$password = getenv(\"DB_PASSWORD\");\n\
    \n\
    if (!\$host || !\$port || !\$database || !\$username || !\$password) {\n\
    echo \"❌ Variables de entorno faltantes:\\n\";\n\
    echo \"   DB_HOST: \" . (\$host ?: \"NO DEFINIDA\") . \"\\n\";\n\
    echo \"   DB_PORT: \" . (\$port ?: \"NO DEFINIDA\") . \"\\n\";\n\
    echo \"   DB_DATABASE: \" . (\$database ?: \"NO DEFINIDA\") . \"\\n\";\n\
    echo \"   DB_USERNAME: \" . (\$username ?: \"NO DEFINIDA\") . \"\\n\";\n\
    echo \"   DB_PASSWORD: \" . (\$password ? \"DEFINIDA\" : \"NO DEFINIDA\") . \"\\n\";\n\
    exit(1);\n\
    }\n\
    \n\
    try {\n\
    \$dsn = \"pgsql:host=\$host;port=\$port;dbname=\$database\";\n\
    \$pdo = new PDO(\$dsn, \$username, \$password);\n\
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n\
    \$stmt = \$pdo->query(\"SELECT 1\");\n\
    echo \"✅ Conexión exitosa\\n\";\n\
    exit(0);\n\
    } catch (Exception \$e) {\n\
    echo \"❌ Error: \" . \$e->getMessage() . \"\\n\";\n\
    exit(1);\n\
    }\n\
    " 2>/dev/null; then\n\
    echo "✅ Base de datos conectada, ejecutando migraciones..."\n\
    php artisan migrate --force\n\
    break\n\
    else\n\
    RETRY_COUNT=$((RETRY_COUNT + 1))\n\
    echo "⚠️ Intento $RETRY_COUNT/$MAX_RETRIES: No se pudo conectar a la base de datos"\n\
    if [ $RETRY_COUNT -lt $MAX_RETRIES ]; then\n\
    echo "⏳ Esperando 15 segundos antes del siguiente intento..."\n\
    sleep 15\n\
    fi\n\
    fi\n\
    done\n\
    \n\
    if [ $RETRY_COUNT -eq $MAX_RETRIES ]; then\n\
    echo "❌ No se pudo conectar a la base de datos después de $MAX_RETRIES intentos"\n\
    echo "🔧 Verificando configuración de base de datos..."\n\
    echo "   DB_HOST: $DB_HOST"\n\
    echo "   DB_DATABASE: $DB_DATABASE"\n\
    echo "   DB_USERNAME: $DB_USERNAME"\n\
    echo "   DB_PORT: $DB_PORT"\n\
    echo "⚠️ Continuando sin migraciones..."\n\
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
    \n\
    # Publicar assets de Livewire y Filament\n\
    echo "📦 Publicando assets de Livewire..."\n\
    php artisan livewire:publish --assets --force\n\
    \n\
    echo "📦 Publicando assets de Filament..."\n\
    php artisan filament:install --panels --force\n\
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
