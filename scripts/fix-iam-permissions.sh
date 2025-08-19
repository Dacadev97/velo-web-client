#!/bin/bash

# Script para solucionar permisos IAM de GitHub Actions
# Ejecutar en Google Cloud Console o con gcloud CLI

echo "🔧 Solucionando permisos IAM para GitHub Actions..."

# Variables
PROJECT_ID="velo-web-469321"
GITHUB_SA_EMAIL="github-actions@velo-web-469321.iam.gserviceaccount.com"
COMPUTE_SA_EMAIL="848211156114-compute@developer.gserviceaccount.com"

echo "📋 Configurando permisos para el proyecto: $PROJECT_ID"
echo "🔑 Service Account de GitHub: $GITHUB_SA_EMAIL"

# 1. Dar permisos para actuar como service accounts
echo "1️⃣ Asignando permisos 'iam.serviceAccounts.actAs'..."
gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$GITHUB_SA_EMAIL" \
    --role="roles/iam.serviceAccountUser"

# 2. Dar permisos de Cloud Run Admin
echo "2️⃣ Asignando permisos 'run.admin'..."
gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$GITHUB_SA_EMAIL" \
    --role="roles/run.admin"

# 3. Dar permisos de Storage Admin (para Artifact Registry)
echo "3️⃣ Asignando permisos 'storage.admin'..."
gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$GITHUB_SA_EMAIL" \
    --role="roles/storage.admin"

# 4. Dar permisos de Cloud Build Service Account
echo "4️⃣ Asignando permisos 'cloudbuild.builds.builder'..."
gcloud projects add-iam-policy-binding $PROJECT_ID \
    --member="serviceAccount:$GITHUB_SA_EMAIL" \
    --role="roles/cloudbuild.builds.builder"

# 5. Dar permisos específicos para actuar como compute service account
echo "5️⃣ Asignando permisos específicos para compute service account..."
gcloud iam service-accounts add-iam-policy-binding $COMPUTE_SA_EMAIL \
    --member="serviceAccount:$GITHUB_SA_EMAIL" \
    --role="roles/iam.serviceAccountUser" \
    --project=$PROJECT_ID

echo "✅ Permisos IAM configurados correctamente!"
echo "🚀 Ahora el deployment debería funcionar correctamente."


