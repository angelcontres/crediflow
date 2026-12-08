# CrediFlow — Motor Multi-Tenant de Microcréditos en Laravel

Backend integral multi-tenant desarrollado en **Laravel 13 (PHP 8.4)** con **PostgreSQL 16 (Docker)** para procesar el ciclo completo de originación, scoring de riesgo, revisión documental y desembolso de microcréditos, exponiendo tanto una **API REST** (`/api/v1/*`) como un **Panel MVC en Blade** (`/t/{tenant}`).

---

## Arquitectura Destacada

- **Multi-Tenancy (Single-Database + Aislamiento Estricto):**
  - Resolución automática mediante `ResolveTenant` middleware (prefijo web `/t/{tenant}` o header `X-Tenant` en API).
  - Contenedor por petición `TenantContext` + Global Scope (`TenantScope`) + trait `BelongsToTenant` que filtra y asigna `tenant_id` automáticamente en Eloquent.
- **Migraciones y Eloquent ORM:**
  - 8 migraciones de dominio con claves foráneas, `SoftDeletes`, índices compuestos `(tenant_id, status, created_at)`, restricción única anti-doble desembolso (`loan_application_id` único en `disbursements`) y tabla polimórfica `workflow_logs` (`morphs('loggable')`).
  - Máquina de estados tipada con **PHP 8.4 Enums** (`LoanStatus`, `RiskTier`, `DocumentStatus`, `UserRole`).
- **Control de Latencia al Levantar y en Ejecución:**
  - **PHP 8.4 nativo** en Windows + solo PostgreSQL en Docker (evita latencia de volúmenes montados).
  - **Laravel Queues** (`EvaluateLoanRiskJob`) para ejecutar el cálculo de scoring fuera del hilo HTTP cuando se opera de forma asíncrona.
  - **Eager Loading** (`with(...)`), índices compuestos por tenant, caché de resolución de tenants (`300s`) y métricas (`30s`), y middleware `MeasureLatency` (`X-Response-Time-Ms`).

---

## Requisitos y Puesta en Marcha

1. **Levantar PostgreSQL 16 en Docker (puerto 5434):**
   ```powershell
   docker compose up -d
   ```

2. **Ejecutar migraciones y seeders (3 entidades: `fintech-rayo`, `cooperativa-andes`, `microfinanzas-sol`):**
   ```powershell
   php artisan migrate:fresh --seed
   ```

3. **Iniciar el servidor web y el worker de colas (en terminales separadas):**
   ```powershell
   php artisan serve
   php artisan queue:work
   ```

4. **Ejecutar la suite de pruebas automatizadas:**
   ```powershell
   php artisan test
   ```

---

## Endpoints Principales

### Web MVC (Blade)
- `GET /` — Selector de Tenants (entidades financieras)
- `GET /t/{tenant}` — Dashboard de cartera, KPIs y filtros por etapa
- `GET /t/{tenant}/applications/create` — Formulario de nueva solicitud
- `GET /t/{tenant}/applications/{id}` — Expediente completo, scoring, documentos, transiciones y desembolso

### API REST (`/api/v1`)
Enviar siempre `-H "X-Tenant: <slug>"` (ej. `fintech-rayo`, `cooperativa-andes`, `microfinanzas-sol`).

```powershell
# Healthcheck + latencia de PostgreSQL
curl -s http://127.0.0.1:8000/api/v1/health

# Listar solicitudes de un tenant
curl -s -H "Accept: application/json" -H "X-Tenant: fintech-rayo" http://127.0.0.1:8000/api/v1/applications

# Métricas del tenant
curl -s -H "Accept: application/json" -H "X-Tenant: fintech-rayo" http://127.0.0.1:8000/api/v1/metrics

# Crear solicitud con evaluación inmediata
curl -s -X POST http://127.0.0.1:8000/api/v1/applications `
  -H "Accept: application/json" `
  -H "Content-Type: application/json" `
  -H "X-Tenant: fintech-rayo" `
  -d '{"applicant_id":1,"credit_product_id":1,"requested_amount":450,"term_months":6,"purpose":"Inventario","evaluate_sync":true}'
```


---

## Documentación Técnica

La documentación completa de ingeniería de software se encuentra en [docs/README.md](docs/README.md):

- [Requerimientos (SRS)](docs/01-requerimientos.md)
- [Historias de Usuario](docs/02-historias-de-usuario.md)
- [Matriz de Trazabilidad](docs/03-matriz-trazabilidad.md)
- [Prototipo y Wireframes](docs/04-prototipo-wireframes.md)
- [SAD — Arquitectura de Software](docs/05-sad.md)
- [ADRs — Decisiones de Arquitectura](docs/adrs/README.md)
- [SDD — Documento de Diseño de Software](docs/sdd/SDD-crediflow.md)
- [Modelo de Datos](docs/06-modelo-datos.md)
- [Diseño de APIs REST](docs/07-diseno-apis.md)
- [Diseño UI/UX](docs/08-diseno-ui-ux.md)
