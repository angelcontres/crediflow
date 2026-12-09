# 05 — Software Architecture Document (SAD)

## 1. Visión General de la Arquitectura

**CrediFlow** adopta una arquitectura **Monolito Modular MVC + Capa de Servicios de Dominio + Colas Asíncronas**, optimizada para multi-tenancy en base de datos compartida (*Single-Database Multi-Tenancy*) y baja latencia de arranque y ejecución en entornos Windows + Docker.

---

## 2. Diagrama de Contexto (C4 Nivel 1)

```mermaid
flowchart LR
    Cliente["Cliente Final (Sin Tenant)<br/>(Navegador Web)"] -->|"HTTPS / Portal Personal<br/>/mi-cuenta, /solicitar, /seguimiento"| CrediFlow["CrediFlow<br/>(Laravel 13 Backend)"]
    Analista["Analista / Supervisor / Admin<br/>(Navegador Web)"] -->|"HTTPS / Workspace Sidebar<br/>/t/{tenant}"| CrediFlow
    Integrador["Sistema Externo / Cliente API<br/>(curl / Postman / App)"] -->|"REST JSON + Bearer Sanctum<br/>/api/v1/*"| CrediFlow
    CrediFlow -->|"SQL / Transacciones / Locks"| PG["PostgreSQL 16<br/>(Docker :5434)"]
```

---

## 3. Diagrama de Contenedores (C4 Nivel 2)

```mermaid
flowchart TD
    subgraph HostWindows["Host Windows (Runtime Nativo PHP 8.4 — Cero Latencia de Mount)"]
        WebServer["Laravel HTTP Kernel<br/>(php artisan serve)"]
        Worker["Laravel Queue Worker<br/>(php artisan queue:work)"]
    end

    subgraph DockerDesktop["Docker Desktop"]
        PG[("PostgreSQL 16 Alpine<br/>crediflow-postgres :5434<br/>Tablas Dominio + cache + jobs")]
    end

    Browser["Navegador (Tailwind CDN)"] -->|"HTML / Form POST"| WebServer
    ApiClient["Cliente REST"] -->|"JSON / X-Tenant"| WebServer
    WebServer -->|"PDO pgsql"| PG
    WebServer -->|"Encola EvaluateLoanRiskJob"| PG
    Worker -->|"Consume jobs & actualiza score"| PG
```

---

## 4. Arquitectura de Componentes (C4 Nivel 3)

```mermaid
flowchart TD
    Req["Petición HTTP (Web / API)"] --> Lat["MeasureLatency Middleware<br/>(Mide ms -> X-Response-Time-Ms)"]
    Lat --> Auth["auth:sanctum / auth<br/>(Valida Bearer Token o Sesión -> 401)"]
    Auth --> Res["ResolveTenant Middleware<br/>(Resuelve tenant desde token/ruta/header -> 403/404)"]
    Res --> Rbac["EnsureUserHasRole Middleware (role:...)<br/>(Valida RBAC: admin/supervisor/analyst -> 403)"]
    Rbac -->|"Set TenantContext"| Ctrl["Controllers (Web y Api)<br/>(CRUD Completo + Workflow)"]
    Ctrl --> Svc["Domain Services<br/>LoanWorkflowService & LoanCalculator"]
    Svc -->|"Aislamiento automático"| ORM["Eloquent ORM + BelongsToTenant<br/>(TenantScope -> WHERE tenant_id = ?)"]
    Svc -->|"Dispatch"| Job["EvaluateLoanRiskJob<br/>(Set & Clear TenantContext)"]
    ORM --> DB[("PostgreSQL 16")]
    Job --> Svc
    Res -->|"terminate(): clear()"| Ctx["TenantContext Singleton"]
```

---

## 5. Estrategia Multi-Tenant

1. **Identificación flexible del Tenant (`ResolveTenant`):**
   - **Web MVC:** segmento `/t/{tenant}` (ej. `/t/fintech-rayo`).
   - **API REST:** encabezado `X-Tenant: fintech-rayo` o query `?tenant=fintech-rayo`.
2. **Almacenamiento del Contexto (`TenantContext`):**
   - Registrado como *singleton* por petición en `AppServiceProvider`.
   - Limpiado explícitamente en `ResolveTenant::terminate()` y en el bloque `finally` de `EvaluateLoanRiskJob` para evitar fugas entre peticiones o jobs.
3. **Aislamiento en Base de Datos (`TenantScope` + `BelongsToTenant`):**
   - Todo modelo de negocio (`User`, `Applicant`, `CreditProduct`, `LoanApplication`, `ApplicationDocument`, `Disbursement`, `WorkflowLog`) aplica automáticamente `WHERE tenant_id = ?` y rellena `tenant_id` en `creating`.
   - **Protección contra Route Model Binding prematuro:** en rutas con `{application}` o `{document}`, los controladores reciben el `int $id` y ejecutan `Model::query()->findOrFail($id)` *después* de `ResolveTenant`, garantizando que `TenantScope` actúe en la consulta SQL (devolviendo `404` ante intentos cruzados).

---

## 6. Estrategia de Latencia y Rendimiento

| Dimensión | Técnica Implementada | Impacto |
|---|---|---|
| **Latencia al levantar** | PHP 8.4 nativo en Windows + solo PostgreSQL en Docker | Evita penalización de volúmenes Docker en NTFS y levanta en <2s |
| **Latencia de assets UI** | Tailwind CSS vía CDN en `layouts/app.blade.php` | Cero tiempo de build Vite/Node al iniciar |
| **Consultas SQL (N+1)** | `with(['applicant', 'creditProduct', 'disbursement'])` en listados y detalles | Mantiene constante el número de queries por pantalla |
| **Índices compuestos** | `(tenant_id, status, created_at)`, `(tenant_id, document_number)`, etc. | Acelera filtros del tablero y evita *full table scans* |
| **Caché de lectura** | `tenant:slug:{slug}` (300s) y `tenant:{id}:metrics` (30s con invalidación al mutar) | Reduce round-trips repetitivos a PostgreSQL |
| **Procesamiento pesado** | `EvaluateLoanRiskJob` despachado tras commit | Desacopla el scoring del ciclo HTTP cuando se usa cola |
| **Instrumentación** | `MeasureLatency` (`X-Response-Time-Ms`) + `/api/v1/health` (`latency_ms` BD) | Visibilidad inmediata de latencia en cada respuesta |

---

## 7. Concurrencia, Integridad y Seguridad

- **Autenticación Stateless + RBAC (3 Capas):** `auth:sanctum` valida tokens Bearer (`401`), `ResolveTenant` impide fugas cross-tenant (`403`/`404`) y `EnsureUserHasRole` restringe operaciones por rol (`client`, `analyst`, `supervisor`, `admin` → `403`).
- **Transiciones y Desembolsos Atómicos:** `LoanWorkflowService::transition()` y `disburse()` usan `DB::transaction()` + `LoanApplication::lockForUpdate()->findOrFail(...)` para serializar cambios concurrentes sobre una misma solicitud.
- **Doble Barrera Anti-Doble Desembolso:** validación de estado `APPROVED` + existencia previa + índice `UNIQUE(loan_application_id)` en la tabla `disbursements`.
- **Validación Estrita de Entrada:** `FormRequest` dedicados validando rangos e integridad referencial dentro del mismo `tenant_id`.
