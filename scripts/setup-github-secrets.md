# 🔐 Configuración de GitHub Secrets para CI/CD

## ❌ **Error Actual:**

```
Error: google-github-actions/auth failed with: the GitHub Action workflow must specify exactly one of "workload_identity_provider" or "credentials_json"!
```

## 🔧 **Solución: Configurar GitHub Secrets**

### **Paso 1: Ir a GitHub Secrets**

1. Ve a tu repositorio: `https://github.com/Dacadev97/Velo-web`
2. Ve a **Settings** → **Secrets and variables** → **Actions**
3. Haz clic en **"New repository secret"**

### **Paso 2: Agregar los Secrets necesarios**

#### **1. GCP_PROJECT_ID**

-   **Name:** `GCP_PROJECT_ID`
-   **Value:** `velo-web-469321` (tu ID de proyecto)

#### **2. WIF_PROVIDER**

-   **Name:** `WIF_PROVIDER`
-   **Value:** `projects/velo-web-469321/locations/global/workloadIdentityPools/github-actions-pool/providers/github-actions-provider`

#### **3. GCP_SA_EMAIL**

-   **Name:** `GCP_SA_EMAIL`
-   **Value:** `github-actions@velo-web-469321.iam.gserviceaccount.com`

#### **4. DB_HOST**

-   **Name:** `DB_HOST`
-   **Value:** `10.0.0.3` (IP de tu Cloud SQL)

#### **5. DB_DATABASE**

-   **Name:** `DB_DATABASE`
-   **Value:** `velo_web`

#### **6. DB_USERNAME**

-   **Name:** `DB_USERNAME`
-   **Value:** `postgres`

#### **7. DB_PASSWORD**

-   **Name:** `DB_PASSWORD`
-   **Value:** `tu_contraseña_de_postgres`

## 🚀 **Alternativa más simple: Usar Service Account Key**

Si el Workload Identity no funciona, podemos usar un enfoque más simple:

### **Modificar el workflow para usar credentials_json:**

```yaml
- name: Google Auth
  id: auth
  uses: "google-github-actions/auth@v2"
  with:
      credentials_json: "${{ secrets.GCP_SA_KEY }}"
```

### **Y agregar este secret:**

-   **Name:** `GCP_SA_KEY`
-   **Value:** (El JSON completo de tu service account)

## 📋 **Lista completa de Secrets necesarios:**

| Secret Name      | Descripción                     | Ejemplo                                                                                                                 |
| ---------------- | ------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `GCP_PROJECT_ID` | ID del proyecto de Google Cloud | `velo-web-469321`                                                                                                       |
| `WIF_PROVIDER`   | Workload Identity Provider      | `projects/velo-web-469321/locations/global/workloadIdentityPools/github-actions-pool/providers/github-actions-provider` |
| `GCP_SA_EMAIL`   | Email del Service Account       | `github-actions@velo-web-469321.iam.gserviceaccount.com`                                                                |
| `DB_HOST`        | Host de la base de datos        | `10.0.0.3`                                                                                                              |
| `DB_DATABASE`    | Nombre de la base de datos      | `velo_web`                                                                                                              |
| `DB_USERNAME`    | Usuario de la base de datos     | `postgres`                                                                                                              |
| `DB_PASSWORD`    | Contraseña de la base de datos  | `tu_contraseña`                                                                                                         |

## 🔍 **Verificar configuración:**

Una vez configurados los secrets, el workflow debería funcionar correctamente y mostrar:

```
✅ Google Auth - Success
✅ Set up Cloud SDK - Success
✅ Configure Docker - Success
```

¿Quieres que te ayude a configurar estos secrets paso a paso?

