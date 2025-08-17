# 🔧 Solución Rápida: Error de Permisos en Google Cloud

## ❌ **Problema Detectado**

```
(gcloud.services.enable) [848211156114-compute@developer.gserviceaccount.com] does not have permission to access projects instance [velo-web-469321]
```

## ✅ **Solución Paso a Paso**

### **Paso 1: Autenticarse con cuenta de administrador**

```bash
# Revocar la autenticación actual
gcloud auth revoke

# Autenticarse con una cuenta que tenga permisos de administrador
gcloud auth login
```

**Importante**: Usa una cuenta que tenga permisos de **Owner** o **Editor** en el proyecto `velo-web-469321`.

### **Paso 2: Verificar el proyecto**

```bash
# Verificar proyecto actual
gcloud config get-value project

# Si no es el correcto, configurarlo
gcloud config set project velo-web-469321
```

### **Paso 3: Verificar permisos**

```bash
# Verificar qué cuenta está autenticada
gcloud auth list

# Verificar permisos en el proyecto
gcloud projects get-iam-policy velo-web-469321 --flatten="bindings[].members" --format="table(bindings.role)" --filter="bindings.members:$(gcloud config get-value account)"
```

### **Paso 4: Habilitar APIs (con permisos correctos)**

```bash
# Habilitar todas las APIs necesarias
gcloud services enable \
  cloudbuild.googleapis.com \
  run.googleapis.com \
  sqladmin.googleapis.com \
  containerregistry.googleapis.com \
  compute.googleapis.com \
  iam.googleapis.com \
  serviceusage.googleapis.com
```

### **Paso 5: Ejecutar script de configuración completa**

```bash
# Descargar el script de permisos
wget https://raw.githubusercontent.com/tu-usuario/velo-web/main/scripts/fix-gcp-permissions.sh
chmod +x fix-gcp-permissions.sh
./fix-gcp-permissions.sh
```

## 🔍 **Verificación**

Después de completar los pasos, ejecuta:

```bash
# Descargar script de verificación
wget https://raw.githubusercontent.com/tu-usuario/velo-web/main/scripts/verify-setup.sh
chmod +x verify-setup.sh
./verify-setup.sh
```

## 🚨 **Si el problema persiste**

### **Opción 1: Usar la consola web de Google Cloud**

1. Ve a [Google Cloud Console](https://console.cloud.google.com)
2. Selecciona el proyecto `velo-web-469321`
3. Ve a "APIs & Services" → "Library"
4. Busca y habilita manualmente:
    - Cloud Build API
    - Cloud Run API
    - Cloud SQL Admin API
    - Container Registry API
    - Compute Engine API
    - Identity and Access Management (IAM) API
    - Service Usage API

### **Opción 2: Crear nuevo proyecto**

Si no tienes permisos en el proyecto actual:

```bash
# Crear nuevo proyecto
gcloud projects create velo-web-nuevo-[ID_UNICO]

# Configurar el nuevo proyecto
gcloud config set project velo-web-nuevo-[ID_UNICO]

# Habilitar facturación (necesario)
# Ve a la consola web y habilita facturación para el nuevo proyecto

# Continuar con la configuración
./scripts/fix-gcp-permissions.sh
```

## 📋 **Checklist de Verificación**

-   [ ] Autenticado con cuenta de administrador
-   [ ] Proyecto configurado correctamente
-   [ ] Todas las APIs habilitadas
-   [ ] Cuenta de servicio creada
-   [ ] Archivo de clave JSON generado
-   [ ] GitHub Secrets configurados

## 🆘 **Soporte**

Si sigues teniendo problemas:

1. **Verifica la facturación**: El proyecto debe tener facturación habilitada
2. **Verifica los permisos**: La cuenta debe tener rol de Owner o Editor
3. **Usa la consola web**: Como alternativa a la línea de comandos
4. **Contacta al administrador**: Si no tienes permisos suficientes

---

**Nota**: El error específico que tienes indica que estás usando una cuenta de servicio (`848211156114-compute@developer.gserviceaccount.com`) que no tiene permisos suficientes. Necesitas autenticarte con una cuenta de usuario que tenga permisos de administrador.
