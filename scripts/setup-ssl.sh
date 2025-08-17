#!/bin/bash

# Script para configurar SSL con Let's Encrypt
# Ejecutar después de configurar el dominio

set -e

DOMAIN=${1:-"tu-dominio.com"}
EMAIL=${2:-"admin@tu-dominio.com"}

if [ -z "$DOMAIN" ] || [ "$DOMAIN" = "tu-dominio.com" ]; then
    echo "❌ Error: Debes especificar un dominio válido"
    echo "Uso: ./setup-ssl.sh tu-dominio.com tu-email@ejemplo.com"
    exit 1
fi

echo "🔒 Configurando SSL para $DOMAIN..."

# Instalar Certbot
echo "📦 Instalando Certbot..."
apt-get update
apt-get install -y certbot python3-certbot-nginx

# Obtener certificado SSL
echo "🎫 Obteniendo certificado SSL..."
certbot --nginx -d $DOMAIN -d www.$DOMAIN --email $EMAIL --agree-tos --non-interactive

# Configurar renovación automática
echo "🔄 Configurando renovación automática..."
(crontab -l 2>/dev/null; echo "0 12 * * * /usr/bin/certbot renew --quiet") | crontab -

# Verificar configuración
echo "✅ Verificando configuración..."
nginx -t

# Reiniciar Nginx
echo "🔄 Reiniciando Nginx..."
systemctl reload nginx

echo "✅ SSL configurado exitosamente para $DOMAIN!"
echo "🔗 Tu sitio ahora está disponible en: https://$DOMAIN"
echo "🔄 El certificado se renovará automáticamente cada 90 días"
