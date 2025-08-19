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

### **Variables de Entorno Requeridas**

```bash
APP_ENV=production
APP_DEBUG=false
APP_URL=https://velo-web-848211156114.us-central1.run.app
DB_CONNECTION=pgsql
DB_HOST=<tu-host>
DB_DATABASE=velo_web
DB_USERNAME=postgres
DB_PASSWORD=<tu-password>
```

### **Secrets de GitHub**

-   `GCP_SA_KEY`
-   `GCP_PROJECT_ID`
-   `DB_HOST`
-   `DB_DATABASE`
-   `DB_USERNAME`
-   `DB_PASSWORD`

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
