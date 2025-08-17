# 🚀 Guía de Despliegue - Velo Web

Esta guía te ayudará a desplegar la aplicación Velo Web en Google Cloud con CI/CD automatizado.

## 📋 Prerrequisitos

-   Cuenta de Google Cloud Platform
-   Dominio configurado (opcional, pero recomendado)
-   Repositorio en GitHub
-   Acceso SSH a la VM

## 🏗️ Arquitectura del Despliegue

```
GitHub → GitHub Actions → Google Cloud Run → PostgreSQL (Cloud SQL)
```

## 📦 Componentes

-   **Aplicación**: Laravel 10 con Filament
-   **Base de datos**: PostgreSQL 15
-   **Contenedores**: Docker + Docker Compose
-   **CI/CD**: GitHub Actions
-   **SSL**: Let's Encrypt
-   **Monitoreo**: Logs y métricas integradas

## 🔧 Paso 1: Configurar Google Cloud

### 1.1 Solucionar Permisos (IMPORTANTE)

Si encuentras errores de permisos, ejecuta este script primero:

```bash
# Descargar y ejecutar el script de permisos
wget https://raw.githubusercontent.com/tu-usuario/velo-web/main/scripts/fix-gcp-permissions.sh
chmod +x fix-gcp-permissions.sh
./fix-gcp-permissions.sh
```

### 1.2 Crear Proyecto (si no existe)

```bash
gcloud projects create velo-web-[ID_UNICO]
gcloud config set project velo-web-[ID_UNICO]
```

### 1.3 Autenticarse con cuenta de administrador

```bash
# Autenticarse con una cuenta que tenga permisos de administrador
gcloud auth login

# Verificar el proyecto actual
gcloud config get-value project
```

### 1.4 Habilitar APIs necesarias

```bash
gcloud services enable \
  cloudbuild.googleapis.com \
  run.googleapis.com \
  sqladmin.googleapis.com \
  containerregistry.googleapis.com \
  compute.googleapis.com \
  iam.googleapis.com \
  serviceusage.googleapis.com
```

### 1.5 Crear VM

```bash
gcloud compute instances create velo-web-vm \
  --zone=us-central1-a \
  --machine-type=e2-medium \
  --image-family=ubuntu-2004-lts \
  --image-project=ubuntu-os-cloud \
  --tags=http-server,https-server \
  --metadata=startup-script='#! /bin/bash
    curl -fsSL https://get.docker.com -o get-docker.sh
    sh get-docker.sh
    usermod -aG docker $USER'
```

### 1.6 Configurar Firewall

```bash
gcloud compute firewall-rules create allow-http \
  --allow tcp:80 \
  --target-tags=http-server \
  --description="Allow HTTP traffic"

gcloud compute firewall-rules create allow-https \
  --allow tcp:443 \
  --target-tags=https-server \
  --description="Allow HTTPS traffic"
```

## 🐳 Paso 2: Configurar VM

### 2.1 Conectar a la VM

```bash
gcloud compute ssh velo-web-vm --zone=us-central1-a
```

### 2.2 Ejecutar script de configuración

```bash
# Descargar el script
wget https://raw.githubusercontent.com/tu-usuario/velo-web/main/scripts/setup-vm.sh
chmod +x setup-vm.sh
sudo ./setup-vm.sh
```

### 2.3 Clonar el repositorio

```bash
cd /opt/velo-web
git clone https://github.com/tu-usuario/velo-web.git .
```

## 🗄️ Paso 3: Configurar Base de Datos

### 3.1 Crear instancia de Cloud SQL

```bash
gcloud sql instances create velo-web-db \
  --database-version=POSTGRES_15 \
  --tier=db-f1-micro \
  --region=us-central1 \
  --storage-type=SSD \
  --storage-size=10GB
```

### 3.2 Crear base de datos

```bash
gcloud sql databases create velo_web --instance=velo-web-db
```

### 3.3 Crear usuario

```bash
gcloud sql users create velo_user \
  --instance=velo-web-db \
  --password=velo_password
```

### 3.4 Configurar conexión

```bash
# Obtener IP de la instancia
gcloud sql instances describe velo-web-db --format="value(connectionName)"
```

## 🔐 Paso 4: Configurar GitHub Secrets

En tu repositorio de GitHub, ve a Settings → Secrets and variables → Actions y agrega:

-   `GCP_PROJECT_ID`: ID de tu proyecto de Google Cloud
-   `GCP_SA_KEY`: Clave JSON de la cuenta de servicio
-   `GCP_REGION`: Región (ej: us-central1)
-   `DB_INSTANCE_NAME`: Nombre de la instancia de Cloud SQL

### 4.1 Crear cuenta de servicio

```bash
gcloud iam service-accounts create github-actions \
  --display-name="GitHub Actions"

gcloud projects add-iam-policy-binding velo-web-[ID_UNICO] \
  --member="serviceAccount:github-actions@velo-web-[ID_UNICO].iam.gserviceaccount.com" \
  --role="roles/run.admin"

gcloud projects add-iam-policy-binding velo-web-[ID_UNICO] \
  --member="serviceAccount:github-actions@velo-web-[ID_UNICO].iam.gserviceaccount.com" \
  --role="roles/storage.admin"

gcloud iam service-accounts keys create key.json \
  --iam-account=github-actions@velo-web-[ID_UNICO].iam.gserviceaccount.com
```

## 🌐 Paso 5: Configurar Dominio (Opcional)

### 5.1 Configurar DNS

Apunta tu dominio a la IP de la VM:

```bash
gcloud compute instances describe velo-web-vm \
  --zone=us-central1-a \
  --format="value(networkInterfaces[0].accessConfigs[0].natIP)"
```

### 5.2 Configurar SSL

```bash
cd /opt/velo-web
chmod +x scripts/setup-ssl.sh
sudo ./scripts/setup-ssl.sh tu-dominio.com tu-email@ejemplo.com
```

## 🚀 Paso 6: Desplegar

### 6.1 Despliegue inicial

```bash
cd /opt/velo-web
./deploy.sh
```

### 6.2 Verificar estado

```bash
./monitor.sh
```

## 🔄 CI/CD Automático

Una vez configurado, cada push a la rama `main` activará:

1. **Pruebas automáticas**: PHPUnit ejecuta todos los tests
2. **Construcción de imagen**: Docker build con el código actualizado
3. **Despliegue**: Actualización automática en Cloud Run
4. **Migraciones**: Actualización de la base de datos

## 📊 Monitoreo

### Logs en tiempo real

```bash
docker-compose logs -f
```

### Estado de contenedores

```bash
./monitor.sh
```

### Métricas de la aplicación

```bash
docker stats
```

## 🔧 Comandos Útiles

### Gestión de la aplicación

```bash
# Reiniciar aplicación
docker-compose restart

# Ver logs
docker-compose logs app

# Acceder a Laravel Tinker
docker-compose exec app php artisan tinker

# Ejecutar migraciones
docker-compose exec app php artisan migrate

# Limpiar caché
docker-compose exec app php artisan cache:clear
```

### Gestión de base de datos

```bash
# Backup
docker-compose exec postgres pg_dump -U velo_user velo_web > backup.sql

# Restaurar
docker-compose exec -T postgres psql -U velo_user velo_web < backup.sql
```

## 🛠️ Solución de Problemas

### Error de permisos

```bash
sudo chown -R $USER:$USER /opt/velo-web
chmod -R 755 /opt/velo-web/storage
```

### Error de conexión a base de datos

```bash
# Verificar estado de PostgreSQL
docker-compose ps postgres
docker-compose logs postgres
```

### Error de SSL

```bash
# Renovar certificado manualmente
sudo certbot renew --force-renewal
sudo systemctl reload nginx
```

## 📞 Soporte

Si encuentras problemas:

1. Revisa los logs: `docker-compose logs`
2. Verifica el estado: `./monitor.sh`
3. Consulta la documentación de Laravel
4. Revisa los logs de GitHub Actions

## 🔄 Actualizaciones

Para actualizar la aplicación:

1. Haz push a la rama `main`
2. GitHub Actions ejecutará automáticamente las pruebas
3. Si las pruebas pasan, se desplegará automáticamente
4. Si fallan, el despliegue se cancelará

---

¡Tu aplicación Velo Web está lista para producción! 🎉
