# 🚀 Configuración de Despliegue - Velo Web

## 📋 **Resumen**

Esta aplicación está configurada para desplegarse automáticamente en Google Cloud Run con las siguientes características:

-   **Producción:** PostgreSQL en Cloud SQL
-   **Desarrollo:** SQLite local
-   **Despliegue automático:** GitHub Actions
-   **URL de producción:** https://velo-web-848211156114.us-central1.run.app

## 🔧 **Configuración de Entornos**

### **Producción (Cloud Run)**

-   **Base de datos:** PostgreSQL
-   **APP_URL:** https://velo-web-848211156114.us-central1.run.app
-   **Variables automáticas:** Configuradas en el script de inicio
-   **Tailwind CSS:** Funciona correctamente con la URL configurada

### **Desarrollo Local**

-   **Base de datos:** SQLite
-   **APP_URL:** http://localhost:8000
-   **Debug:** Habilitado

## 🗄️ **Configuración de Base de Datos**

### **Producción (PostgreSQL)**

```bash
DB_CONNECTION=pgsql
DB_HOST=<tu-host-postgresql>
DB_PORT=5432
DB_DATABASE=velo_web
DB_USERNAME=postgres
DB_PASSWORD=<tu-password>
```

### **Desarrollo (SQLite)**

```bash
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/database.sqlite
```

## 🔑 **Secrets de GitHub necesarios**

Configura estos secrets en tu repositorio de GitHub:

-   `GCP_SA_KEY`: Clave de cuenta de servicio de Google Cloud
-   `GCP_PROJECT_ID`: ID del proyecto de Google Cloud
-   `DB_HOST`: Host de PostgreSQL
-   `DB_DATABASE`: Nombre de la base de datos
-   `DB_USERNAME`: Usuario de PostgreSQL
-   `DB_PASSWORD`: Contraseña de PostgreSQL

## 🚀 **Comandos de Despliegue**

### **Despliegue automático**

```bash
# Se ejecuta automáticamente al hacer push a main
git push origin main
```

### **Despliegue manual**

```bash
# Construir y desplegar
gcloud run deploy velo-web \
  --source . \
  --region us-central1 \
  --platform managed \
  --allow-unauthenticated
```

### **Desarrollo local**

```bash
# Usar Docker Compose para desarrollo
docker-compose -f docker-compose.dev.yml up --build
```

## 📊 **Monitoreo y Logs**

### **Ver logs de producción**

```bash
gcloud run services logs read velo-web --region=us-central1 --limit=50
```

### **Ver estado del servicio**

```bash
gcloud run services describe velo-web --region=us-central1
```

## 🔧 **Solución de Problemas**

### **Error 500**

1. Verificar variables de entorno
2. Revisar logs de Cloud Run
3. Verificar conexión a base de datos

### **Estilos de Tailwind no cargan**

1. Verificar que APP_URL esté configurada correctamente
2. Limpiar caché: `php artisan cache:clear`

### **Problemas de base de datos**

1. Verificar credenciales de PostgreSQL
2. Ejecutar migraciones: `php artisan migrate --force`

## 📝 **Notas Importantes**

-   **SQLite:** Solo para desarrollo local
-   **PostgreSQL:** Para producción y backups
-   **APP_URL:** Crítica para que funcionen los estilos de Tailwind
-   **Migraciones:** Se ejecutan automáticamente en cada despliegue
-   **Caché:** Se limpia automáticamente en cada despliegue

## 🎯 **URLs Importantes**

-   **Aplicación:** https://velo-web-848211156114.us-central1.run.app
-   **Admin Filament:** https://velo-web-848211156114.us-central1.run.app/admin
-   **Consola Google Cloud:** https://console.cloud.google.com/run?project=velo-web-469321
