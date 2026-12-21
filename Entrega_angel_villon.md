# CrediFlow — Guía de Entrega, Instalación y Credenciales

**Caso Práctico:** Desarrollo integral del backend para procesar flujos de trabajo transaccionales específicos (Motor Multi-Tenant de Microcréditos).

- **Repositorio GitHub:** https://github.com/angelcontres/crediflow
- **Rama principal:** `main`
- **Stack:** Laravel 13 (PHP 8.4) · PostgreSQL 16 (Docker) · Laravel Sanctum (Bearer) · Laravel Queues · Tailwind CSS + Chart.js
- **Suite de Pruebas:** 63 pruebas automatizadas PHPUnit (483 assertions)

---

## 1. Requisitos Previos

- **PHP 8.3+** (recomendado 8.4) con extensiones `pdo_pgsql`, `pgsql`, `pdo_sqlite`
- **Composer 2.x**
- **Docker Desktop** (para levantar PostgreSQL 16)

---

## 2. Instalación y Puesta en Marcha

### Opción A — Despliegue Total en 1 Solo Comando (Docker Compose — Recomendada)
No requiere instalar PHP ni Composer en tu máquina. Levanta automáticamente **PostgreSQL 16**, **Laravel App (`:8000`)**, **Queue Worker**, ejecuta las **15 migraciones** y carga los **datos demo** al primer arranque:

```powershell
git clone https://github.com/angelcontres/crediflow.git
cd crediflow
docker compose up -d --build
```

Espera ~15–25 segundos a que los contenedores queden en estado `healthy` (`docker compose ps`) y abre directamente:
- **Aplicación Web:** http://localhost:8000
- **API Playground (Swagger/OpenAPI):** http://localhost:8000/api/docs
- **Healthcheck API:** http://localhost:8000/api/v1/health

*(Para ejecutar los 63 tests dentro de Docker: `docker compose exec app php artisan test`)*

---

### Opción B — Desarrollo Local con PHP Nativo + PostgreSQL en Docker
```powershell
git clone https://github.com/angelcontres/crediflow.git
cd crediflow
composer install
Copy-Item .env.example .env
php artisan key:generate
docker compose up -d postgres
php artisan migrate:fresh --seed
php artisan serve
# En otra terminal:
php artisan queue:work
```

### Verificar Migraciones y Pruebas Automatizadas
```powershell
# Ver estado de las 15 migraciones en PostgreSQL
php artisan migrate:status

# Ejecutar la suite completa (63 tests)
php artisan test
```

---

## 3. Credenciales de Acceso (Entorno Demo)

> **Contraseña universal para todas las cuentas demo:** `password`

### A. Cliente Personal (Sin Tenant — Portal `/mi-cuenta`)
Permite iniciar sesión **sin pertenecer a ninguna entidad financiera**, ver el historial de microcréditos, pagar cuotas reales, ver notificaciones y descargar comprobantes PDF.

| Rol | Correo | Contraseña | Cédula Vinculada | Ruta Inicial |
| :--- | :--- | :--- | :--- | :--- |
| `client` (`tenant_id = null`) | `cliente@crediflow.test` | `password` | `17234011201` | `/mi-cuenta` |

### B. Operadores por Entidad Financiera (Multi-Tenant + RBAC)

| Entidad (Tenant) | Slug (`X-Tenant`) | Rol | Correo | Contraseña | Workspace |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Fintech Rayo** | `fintech-rayo` | `admin` | `admin@fintech-rayo.test` | `password` | `/t/fintech-rayo` |
| **Fintech Rayo** | `fintech-rayo` | `supervisor` | `supervisor@fintech-rayo.test` | `password` | `/t/fintech-rayo` |
| **Fintech Rayo** | `fintech-rayo` | `analyst` | `analista@fintech-rayo.test` | `password` | `/t/fintech-rayo` |
| **Cooperativa Andes** | `cooperativa-andes` | `admin` | `admin@cooperativa-andes.test` | `password` | `/t/cooperativa-andes` |
| **Cooperativa Andes** | `cooperativa-andes` | `supervisor` | `supervisor@cooperativa-andes.test` | `password` | `/t/cooperativa-andes` |
| **Cooperativa Andes** | `cooperativa-andes` | `analyst` | `analista@cooperativa-andes.test` | `password` | `/t/cooperativa-andes` |
| **MicroFinanzas Sol** | `microfinanzas-sol` | `admin` | `admin@microfinanzas-sol.test` | `password` | `/t/microfinanzas-sol` |
| **MicroFinanzas Sol** | `microfinanzas-sol` | `supervisor` | `supervisor@microfinanzas-sol.test` | `password` | `/t/microfinanzas-sol` |
| **MicroFinanzas Sol** | `microfinanzas-sol` | `analyst` | `analista@microfinanzas-sol.test` | `password` | `/t/microfinanzas-sol` |

### C. Base de Datos PostgreSQL 16 (Docker)
| Parámetro | Valor |
| :--- | :--- |
| Host | `127.0.0.1` |
| Puerto | `5434` |
| Base de datos | `crediflow` |
| Usuario | `crediflow` |
| Contraseña | `crediflow_secret` |

---

## 4. Guía de Recorrido Funcional (Paso a Paso)

### Paso 1 — Landing Comercial y Simulador
- Abrir `http://127.0.0.1:8000/`
- Probar el selector de 4 temas en el Hero (**Jade / Sakura / Cyber / Shogun**), el **Showcase Dual**, la **Máquina de Estados con Auto-Demo**, el **Simulador de Scoring** y el botón **Probar `/api/v1/health`**.

### Paso 2 — Flujo de Cliente Personal (Sin Tenant)
1. Ir a `http://127.0.0.1:8000/login` y hacer clic en **"Cliente Personal (Sin Tenant)"** (`cliente@crediflow.test`).
2. Explorar los 3 apartados del Sidebar en `/mi-cuenta`:
   - **Bienvenida:** Saludo dinámico, Score radial SVG y accesos rápidos.
   - **Mis Créditos y Pagos:** Ver cronograma de cuotas, hacer clic en **"Pagar Cuota #1"** (se registra en `loan_payments`, actualiza barra de progreso y dispara notificación en la campanita 🔔) y abrir **"Comprobante PDF ↗"**.
   - **Mi Perfil y Cédula:** Editar nombre o cédula vinculada.
3. Hacer clic en **"+ Solicitar Microcrédito"** para crear una nueva solicitud evaluada al instante.

*(También se puede probar el autoservicio sin login en `http://127.0.0.1:8000/solicitar` y consultar por código o cédula+correo en `http://127.0.0.1:8000/seguimiento`.)*

### Paso 3 — Flujo Operativo, RBAC y Desembolso Atómico
1. Iniciar sesión en `/login` como **Admin Fintech Rayo** (`admin@fintech-rayo.test`).
2. En `/t/fintech-rayo`:
   - Revisar KPIs y las **3 gráficas analíticas Chart.js** (Embudo, Tiers de Riesgo, Volumen por Producto).
   - Abrir la campanita 🔔 de notificaciones en la barra superior.
   - Entrar a cualquier solicitud (**Gestionar →**): verificar documentos KYC, cambiar estado a **Aprobada** o **Rechazada**, ejecutar **Desembolso Atómico** (protegido contra doble desembolso) y registrar cuotas.
   - Probar los módulos CRUD del Sidebar: **Clientes**, **Productos de Crédito**, **Equipo y Roles** y **Ajustes White-Label** (`/t/fintech-rayo/settings`, cambiar el color de marca y guardar).
3. **Probar RBAC (`403 Forbidden`):** Cerrar sesión e iniciar con `analista@fintech-rayo.test` — comprobar que **Equipo y Roles** y **Ajustes White-Label** quedan ocultos y bloqueados con `403`, igual que aprobar/rechazar o desembolsar.

### Paso 4 — API REST Stateless (Sanctum + Aislamiento + RBAC)
1. Abrir el Playground interactivo en `http://127.0.0.1:8000/api/docs` (especificación OpenAPI en `/api/openapi.json`).
2. Ejecutar `GET /api/v1/applications` **sin token** → devuelve **`401 Unauthorized`**.
3. Hacer clic en **"Obtener Token"** (`admin@fintech-rayo.test`) y volver a ejecutar → devuelve **`200 OK`** con `X-Response-Time-Ms` y datos aislados al tenant.

#### Ejemplo desde PowerShell
```powershell
# 1. Sin token -> 401 Unauthorized
curl -i -H "Accept: application/json" http://127.0.0.1:8000/api/v1/applications

# 2. Login Sanctum -> Obtener Bearer token
$res = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/v1/auth/login `
  -Headers @{ Accept = "application/json" } -ContentType "application/json" `
  -Body '{"email":"admin@fintech-rayo.test","password":"password"}'

# 3. Consultar solicitudes (aislamiento automático por token)
Invoke-RestMethod -Uri http://127.0.0.1:8000/api/v1/applications `
  -Headers @{ Accept = "application/json"; Authorization = "Bearer $($res.access_token)" }

# 4. Intentar cruce de tenant -> 403 Forbidden
curl -i -H "Accept: application/json" `
  -H "Authorization: Bearer $($res.access_token)" `
  -H "X-Tenant: cooperativa-andes" `
  http://127.0.0.1:8000/api/v1/applications
```

---

## 5. Documentación de Ingeniería Incluida

Toda la documentación técnica se encuentra en `docs/`:
- `docs/01-requerimientos.md` — Especificación de Requerimientos (SRS)
- `docs/02-historias-de-usuario.md` — Historias de Usuario
- `docs/03-matriz-trazabilidad.md` — Matriz de Trazabilidad
- `docs/05-sad.md` — Arquitectura de Software (C4 + Seguridad 3 Capas)
- `docs/06-modelo-datos.md` — Diagrama ER y 15 Migraciones
- `docs/07-diseno-apis.md` — Contratos API REST v1 (Sanctum + RBAC)
- `docs/08-diseno-ui-ux.md` — Diseño UI/UX (Landing + `/mi-cuenta` + Sidebar)
- `docs/adrs/` — Registros de Decisiones de Arquitectura (ADRs)
- `docs/sdd/SDD-crediflow.md` — Documento de Diseño de Software (SDD)
