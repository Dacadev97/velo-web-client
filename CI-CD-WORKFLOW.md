# 🔄 Flujo de CI/CD - Velo Web

## 📋 **Resumen del Flujo**

### **🧪 Pruebas Automáticas**

-   **Se ejecutan en TODAS las ramas** cuando hay push o pull request
-   **Archivo:** `.github/workflows/test.yml`
-   **Incluye:** Tests unitarios y de integración
-   **Base de datos:** PostgreSQL temporal para pruebas

### **🚀 Despliegue Automático**

-   **Solo se ejecuta en la rama `main`**
-   **Archivo:** `.github/workflows/deploy.yml`
-   **Incluye:** Tests + Build + Deploy a Google Cloud
-   **Condición:** Las pruebas deben pasar exitosamente

## 🔄 **Flujo Completo**

### **1. Desarrollo en Ramas de Feature**

```bash
git checkout -b feature/nueva-funcionalidad
# Hacer cambios...
git push origin feature/nueva-funcionalidad
```

✅ **Resultado:** Se ejecutan automáticamente las pruebas

### **2. Pull Request a Develop**

```bash
git checkout develop
git merge feature/nueva-funcionalidad
git push origin develop
```

✅ **Resultado:** Se ejecutan automáticamente las pruebas

### **3. Merge a Main (Despliegue)**

```bash
git checkout main
git merge develop
git push origin main
```

✅ **Resultado:**

1. Se ejecutan las pruebas
2. Si pasan → Se construye la imagen Docker
3. Se despliega a Google Cloud Run
4. Se actualiza la base de datos

## 🛡️ **Protecciones**

### **Barreras de Calidad:**

-   ❌ **Si las pruebas fallan** → No se despliega
-   ✅ **Solo código probado** llega a producción
-   🔒 **Solo rama main** puede desplegar

### **Seguridad:**

-   🔐 **Workload Identity** para autenticación con GCP
-   🚫 **No credenciales hardcodeadas**
-   🔒 **Acceso controlado** a recursos de producción

## 📊 **Monitoreo**

### **GitHub Actions:**

-   📈 **Dashboard:** `https://github.com/Dacadev97/Velo-web/actions`
-   📋 **Resúmenes:** Cada ejecución genera un resumen
-   🔍 **Logs detallados** para debugging

### **Google Cloud:**

-   🌐 **URL de producción:** [Se mostrará después del primer deploy]
-   📊 **Cloud Run logs:** Monitoreo de la aplicación
-   🗄️ **Cloud SQL:** Estado de la base de datos

## 🚨 **Alertas**

### **Fallos de Pruebas:**

-   📧 **Notificación automática** en GitHub
-   🔴 **Badge rojo** en el repositorio
-   📋 **Resumen detallado** de qué falló

### **Fallos de Despliegue:**

-   📧 **Notificación automática** en GitHub
-   🔴 **Rollback automático** (si está configurado)
-   📋 **Logs de error** para debugging

## 🔧 **Comandos Útiles**

### **Ejecutar Pruebas Localmente:**

```bash
# Todas las pruebas
vendor/bin/phpunit

# Pruebas específicas
vendor/bin/phpunit tests/Feature/KioscoIngresoTest.php

# Con cobertura
vendor/bin/phpunit --coverage-html coverage
```

### **Verificar Estado:**

```bash
# Estado de las migraciones
php artisan migrate:status

# Estado de la base de datos
php artisan db:show

# Configuración de la aplicación
php artisan config:show
```

## 📝 **Notas Importantes**

1. **Siempre hacer pull antes de push**
2. **Crear ramas para nuevas funcionalidades**
3. **No hacer push directo a main**
4. **Revisar los resultados de las pruebas**
5. **Verificar el despliegue después de merge a main**
