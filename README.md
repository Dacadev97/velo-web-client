# 🚀 Velo Web

Aplicación Laravel para gestión de gimnasio con Filament Admin.

## 🌐 **URLs**

-   **Producción:** https://velo-web-848211156114.us-central1.run.app
-   **Admin:** https://velo-web-848211156114.us-central1.run.app/admin

## 🗄️ **Base de Datos**

-   **Producción:** PostgreSQL (Cloud SQL)
-   **Desarrollo:** SQLite
-   **Tests:** PostgreSQL

## 🚀 **Despliegue**

### **Automático (GitHub Actions)**

```bash
git push origin main
```

### **Local con Docker**

```bash
docker-compose up --build
```

## 🔧 **Configuración**

### **Secrets de GitHub necesarios**

-   `GCP_SA_KEY`: Clave de servicio de Google Cloud
-   `GCP_PROJECT_ID`: ID del proyecto de Google Cloud
-   `DB_HOST`: Host de Cloud SQL
-   `DB_DATABASE`: Nombre de la base de datos
-   `DB_USERNAME`: Usuario de la base de datos
-   `DB_PASSWORD`: Contraseña de la base de datos

### **Variables de Entorno en Cloud Run**

```bash
APP_ENV=production
APP_DEBUG=false
APP_URL=https://velo-web-848211156114.us-central1.run.app
DB_CONNECTION=pgsql
DB_HOST=<tu-host>
DB_DATABASE=velo_web
DB_USERNAME=<tu-usuario>
DB_PASSWORD=<tu-password>
```

## 🧪 **Tests**

```bash
vendor/bin/phpunit
```

## 📦 **Tecnologías**

-   **Backend:** Laravel 10
-   **Admin:** Filament
-   **Base de datos:** PostgreSQL / SQLite
-   **Despliegue:** Google Cloud Run
-   **CI/CD:** GitHub Actions

## 🐳 **Contenedores**

-   **app:** Laravel + Nginx
-   **postgres:** PostgreSQL 15 (solo desarrollo local)

## 📊 **Monitoreo**

```bash
# Ver logs de Cloud Run
gcloud run services logs read velo-web --region=us-central1

# Ver estado del servicio
gcloud run services describe velo-web --region=us-central1
```

## 🔧 **Solución de Problemas**

Si hay errores 500, verifica:

1. Que todos los secrets estén configurados en GitHub
2. Que la base de datos esté accesible desde Cloud Run
3. Que las migraciones se ejecuten correctamente
