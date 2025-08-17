#!/bin/bash

# Script para verificar que toda la configuración esté correcta
# Ejecutar después de completar todos los pasos de configuración

set -e

echo "🔍 Verificando configuración de Velo Web..."

# Verificar Google Cloud CLI
echo "📋 Verificando Google Cloud CLI..."
if ! command -v gcloud &> /dev/null; then
    echo "❌ Google Cloud CLI no está instalado"
    exit 1
else
    echo "✅ Google Cloud CLI está instalado"
fi

# Verificar autenticación
echo "🔐 Verificando autenticación..."
if gcloud auth list --filter=status:ACTIVE --format="value(account)" | grep -q .; then
    echo "✅ Usuario autenticado: $(gcloud auth list --filter=status:ACTIVE --format='value(account)')"
else
    echo "❌ No hay usuarios autenticados"
    echo "Ejecuta: gcloud auth login"
    exit 1
fi

# Verificar proyecto
echo "📁 Verificando proyecto..."
PROJECT_ID=$(gcloud config get-value project)
if [ -n "$PROJECT_ID" ]; then
    echo "✅ Proyecto configurado: $PROJECT_ID"
else
    echo "❌ No hay proyecto configurado"
    exit 1
fi

# Verificar APIs habilitadas
echo "🚀 Verificando APIs habilitadas..."
REQUIRED_APIS=(
    "cloudbuild.googleapis.com"
    "run.googleapis.com"
    "sqladmin.googleapis.com"
    "containerregistry.googleapis.com"
    "compute.googleapis.com"
    "iam.googleapis.com"
    "serviceusage.googleapis.com"
)

for api in "${REQUIRED_APIS[@]}"; do
    if gcloud services list --enabled --filter="name:$api" --format="value(name)" | grep -q "$api"; then
        echo "✅ $api está habilitada"
    else
        echo "❌ $api NO está habilitada"
        echo "Ejecuta: gcloud services enable $api"
    fi
done

# Verificar cuenta de servicio
echo "🔑 Verificando cuenta de servicio..."
SERVICE_ACCOUNT="github-actions@$PROJECT_ID.iam.gserviceaccount.com"
if gcloud iam service-accounts describe "$SERVICE_ACCOUNT" &> /dev/null; then
    echo "✅ Cuenta de servicio existe: $SERVICE_ACCOUNT"
else
    echo "❌ Cuenta de servicio no existe"
    echo "Ejecuta el script: ./scripts/fix-gcp-permissions.sh"
fi

# Verificar archivo de clave
echo "📄 Verificando archivo de clave..."
if [ -f "github-actions-key.json" ]; then
    echo "✅ Archivo de clave existe: github-actions-key.json"
else
    echo "❌ Archivo de clave no existe"
    echo "Ejecuta el script: ./scripts/fix-gcp-permissions.sh"
fi

# Verificar Docker
echo "🐳 Verificando Docker..."
if command -v docker &> /dev/null; then
    echo "✅ Docker está instalado"
    if docker info &> /dev/null; then
        echo "✅ Docker está funcionando"
    else
        echo "❌ Docker no está funcionando"
        echo "Ejecuta: sudo systemctl start docker"
    fi
else
    echo "❌ Docker no está instalado"
fi

# Verificar Docker Compose
echo "📦 Verificando Docker Compose..."
if command -v docker-compose &> /dev/null; then
    echo "✅ Docker Compose está instalado"
else
    echo "❌ Docker Compose no está instalado"
fi

# Verificar archivos de configuración
echo "📋 Verificando archivos de configuración..."
REQUIRED_FILES=(
    "Dockerfile"
    "docker-compose.yml"
    "docker/nginx.conf"
    "docker/supervisord.conf"
    ".github/workflows/deploy.yml"
    "database/schema.sql"
)

for file in "${REQUIRED_FILES[@]}"; do
    if [ -f "$file" ]; then
        echo "✅ $file existe"
    else
        echo "❌ $file NO existe"
    fi
done

# Verificar permisos de directorios
echo "🔐 Verificando permisos..."
if [ -d "storage" ]; then
    if [ -w "storage" ]; then
        echo "✅ Directorio storage tiene permisos de escritura"
    else
        echo "❌ Directorio storage NO tiene permisos de escritura"
        echo "Ejecuta: chmod -R 755 storage"
    fi
else
    echo "❌ Directorio storage no existe"
fi

if [ -d "bootstrap/cache" ]; then
    if [ -w "bootstrap/cache" ]; then
        echo "✅ Directorio bootstrap/cache tiene permisos de escritura"
    else
        echo "❌ Directorio bootstrap/cache NO tiene permisos de escritura"
        echo "Ejecuta: chmod -R 755 bootstrap/cache"
    fi
else
    echo "❌ Directorio bootstrap/cache no existe"
fi

echo ""
echo "🎯 Resumen de verificación:"
echo "Si todos los elementos están marcados con ✅, tu configuración está lista."
echo "Si hay elementos marcados con ❌, sigue las instrucciones para solucionarlos."
echo ""
echo "📋 Próximos pasos:"
echo "1. Configurar GitHub Secrets con la información del archivo github-actions-key.json"
echo "2. Hacer push del código a la rama main"
echo "3. Verificar que el pipeline de GitHub Actions se ejecute correctamente"
