#!/bin/bash

# Script para solucionar problemas de permisos en Google Cloud
# Ejecutar este script antes de configurar el proyecto

set -e

echo "🔧 Solucionando permisos de Google Cloud..."

# Verificar si gcloud está instalado
if ! command -v gcloud &> /dev/null; then
    echo "❌ Google Cloud CLI no está instalado"
    echo "Instalando Google Cloud CLI..."
    
    # Para Ubuntu/Debian
    if command -v apt-get &> /dev/null; then
        curl https://packages.cloud.google.com/apt/doc/apt-key.gpg | sudo apt-key add -
        echo "deb https://packages.cloud.google.com/apt cloud-sdk main" | sudo tee -a /etc/apt/sources.list.d/google-cloud-sdk.list
        sudo apt-get update && sudo apt-get install -y google-cloud-cli
    else
        echo "❌ Sistema operativo no soportado. Instala Google Cloud CLI manualmente."
        exit 1
    fi
fi

# Verificar autenticación actual
echo "🔍 Verificando autenticación actual..."
gcloud auth list

# Autenticarse con una cuenta que tenga permisos de administrador
echo "🔐 Iniciando autenticación..."
echo "Por favor, sigue las instrucciones en el navegador para autenticarte con una cuenta que tenga permisos de administrador del proyecto."
gcloud auth login

# Verificar el proyecto actual
echo "📋 Proyecto actual:"
gcloud config get-value project

# Si no hay proyecto configurado, pedir al usuario que lo especifique
if [ -z "$(gcloud config get-value project)" ]; then
    echo "❌ No hay proyecto configurado"
    read -p "Ingresa el ID de tu proyecto de Google Cloud: " PROJECT_ID
    gcloud config set project $PROJECT_ID
fi

# Verificar permisos del usuario actual
echo "🔍 Verificando permisos..."
gcloud projects get-iam-policy $(gcloud config get-value project) --flatten="bindings[].members" --format="table(bindings.role)" --filter="bindings.members:$(gcloud config get-value account)"

# Habilitar APIs necesarias
echo "🚀 Habilitando APIs necesarias..."
gcloud services enable \
    cloudbuild.googleapis.com \
    run.googleapis.com \
    sqladmin.googleapis.com \
    containerregistry.googleapis.com \
    compute.googleapis.com \
    iam.googleapis.com \
    serviceusage.googleapis.com

echo "✅ APIs habilitadas correctamente"

# Crear cuenta de servicio para GitHub Actions
echo "🔑 Creando cuenta de servicio para GitHub Actions..."
SERVICE_ACCOUNT_NAME="github-actions"
PROJECT_ID=$(gcloud config get-value project)

# Verificar si la cuenta de servicio ya existe
if gcloud iam service-accounts describe $SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com &> /dev/null; then
    echo "⚠️ La cuenta de servicio ya existe"
else
    gcloud iam service-accounts create $SERVICE_ACCOUNT_NAME \
        --display-name="GitHub Actions Service Account"
fi

# Asignar roles necesarios
echo "🔐 Asignando roles a la cuenta de servicio..."
gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com" \
    --role="roles/run.admin"

gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com" \
    --role="roles/storage.admin"

gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com" \
    --role="roles/cloudbuild.builds.builder"

gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com" \
    --role="roles/iam.serviceAccountUser"

# Crear y descargar la clave JSON
echo "📄 Creando clave JSON para GitHub Actions..."
gcloud iam service-accounts keys create github-actions-key.json \
    --iam-account=$SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com

echo "✅ Configuración completada!"
echo ""
echo "📋 Información importante:"
echo "Proyecto ID: $PROJECT_ID"
echo "Cuenta de servicio: $SERVICE_ACCOUNT_NAME@$PROJECT_ID.iam.gserviceaccount.com"
echo "Archivo de clave: github-actions-key.json"
echo ""
echo "🔐 Configura estos valores en GitHub Secrets:"
echo "- GCP_PROJECT_ID: $PROJECT_ID"
echo "- GCP_SA_KEY: (contenido del archivo github-actions-key.json)"
echo "- GCP_REGION: us-central1 (o tu región preferida)"
echo ""
echo "⚠️ IMPORTANTE: No compartas el archivo github-actions-key.json"
