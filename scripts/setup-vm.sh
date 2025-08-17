#!/bin/bash

# Script para configurar VM en Google Cloud
# Ejecutar como root o con sudo

set -e

echo "🚀 Configurando VM para Velo Web..."

# Actualizar sistema
echo "📦 Actualizando sistema..."
apt-get update && apt-get upgrade -y

# Instalar dependencias básicas
echo "🔧 Instalando dependencias básicas..."
apt-get install -y \
    apt-transport-https \
    ca-certificates \
    curl \
    gnupg \
    lsb-release \
    software-properties-common \
    git \
    unzip \
    wget

# Instalar Docker
echo "🐳 Instalando Docker..."
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | gpg --dearmor -o /usr/share/keyrings/docker-archive-keyring.gpg

echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/usr/share/keyrings/docker-archive-keyring.gpg] https://download.docker.com/linux/ubuntu \
  $(lsb_release -cs) stable" | tee /etc/apt/sources.list.d/docker.list > /dev/null

apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io

# Agregar usuario actual al grupo docker
usermod -aG docker $USER

# Instalar Docker Compose
echo "📦 Instalando Docker Compose..."
curl -L "https://github.com/docker/compose/releases/download/v2.20.0/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
chmod +x /usr/local/bin/docker-compose

# Instalar Google Cloud CLI
echo "☁️ Instalando Google Cloud CLI..."
curl https://packages.cloud.google.com/apt/doc/apt-key.gpg | apt-key add -
echo "deb https://packages.cloud.google.com/apt cloud-sdk main" | tee -a /etc/apt/sources.list.d/google-cloud-sdk.list
apt-get update && apt-get install -y google-cloud-cli

# Configurar firewall
echo "🔥 Configurando firewall..."
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable

# Crear directorio para la aplicación
echo "📁 Creando directorio para la aplicación..."
mkdir -p /opt/velo-web
cd /opt/velo-web

# Crear script de despliegue
cat > deploy.sh << 'EOF'
#!/bin/bash
set -e

echo "🚀 Desplegando Velo Web..."

# Obtener el código más reciente
git pull origin main

# Construir y levantar contenedores
docker-compose down
docker-compose build --no-cache
docker-compose up -d

# Ejecutar migraciones
docker-compose exec app php artisan migrate --force

# Limpiar caché
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache

echo "✅ Despliegue completado!"
EOF

chmod +x deploy.sh

# Crear script de monitoreo
cat > monitor.sh << 'EOF'
#!/bin/bash
echo "📊 Estado de los contenedores:"
docker-compose ps

echo ""
echo "📈 Uso de recursos:"
docker stats --no-stream

echo ""
echo "📝 Logs recientes:"
docker-compose logs --tail=20
EOF

chmod +x monitor.sh

# Configurar sistema de logs
echo "📝 Configurando sistema de logs..."
mkdir -p /var/log/velo-web
cat > /etc/logrotate.d/velo-web << 'EOF'
/var/log/velo-web/*.log {
    daily
    missingok
    rotate 52
    compress
    delaycompress
    notifempty
    create 644 root root
}
EOF

# Configurar variables de entorno
echo "🔧 Configurando variables de entorno..."
cat > .env.production << 'EOF'
APP_NAME="Velo Web"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://tu-dominio.com

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=velo_web
DB_USERNAME=velo_user
DB_PASSWORD=velo_password

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MEMCACHED_HOST=127.0.0.1

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_HOST=
PUSHER_PORT=443
PUSHER_SCHEME=https
PUSHER_APP_CLUSTER=mt1

VITE_APP_NAME="${APP_NAME}"
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_HOST="${PUSHER_HOST}"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
EOF

echo "✅ Configuración de VM completada!"
echo ""
echo "📋 Próximos pasos:"
echo "1. Configurar Google Cloud SQL para PostgreSQL"
echo "2. Configurar dominio y SSL"
echo "3. Configurar GitHub Actions secrets"
echo "4. Ejecutar: cd /opt/velo-web && ./deploy.sh"
echo ""
echo "🔧 Comandos útiles:"
echo "- ./monitor.sh - Ver estado de la aplicación"
echo "- docker-compose logs -f - Ver logs en tiempo real"
echo "- docker-compose exec app php artisan tinker - Acceder a Laravel Tinker"
