# 07 — Diseño de APIs REST (`/api/v1`)

## 1. Convenciones Generales

- **Base URL:** `http://127.0.0.1:8000/api/v1`
- **Formato:** `application/json` (enviar `Accept: application/json`).
- **Autenticación Stateless (Capa 1):** Laravel Sanctum con header obligatorio **`Authorization: Bearer <token>`** en todas las rutas protegidas. Sin token válido devuelve **`401 Unauthorized`**.
- **Identificación de Tenant (Capa 2):** `ResolveTenant` extrae automáticamente el `tenant_id` del usuario autenticado (o valida el header opcional `X-Tenant: <slug>`). Si un usuario autenticado intenta acceder a otro tenant, devuelve **`403 Forbidden`**.
- **Control de Acceso RBAC (Capa 3):** middleware `role:...` (`EnsureUserHasRole`) valida el rol (`analyst`, `supervisor`, `admin`) y devuelve **`403 Forbidden`** si el usuario no tiene permiso.
- **Instrumentación de Latencia:** toda respuesta incluye el header **`X-Response-Time-Ms`** calculado por `MeasureLatency`.

### Códigos de Error Estándar
- **`401 Unauthorized`:** Token ausente, expirado o credenciales inválidas.
- **`403 Forbidden`:** Intento de acceso cross-tenant o rol insuficiente (RBAC).
- **`404 Not Found`:** Tenant inactivo/inexistente o recurso fuera del tenant activo.
- **`422 Unprocessable Entity`:** Validación `FormRequest`, transición inválida, documento rechazado al aprobar o doble desembolso.

---

## 2. Catálogo de Endpoints

### Públicos (Sin Token)
| Método | Ruta | Controlador | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/health` | `HealthController@health` | Verifica estado de la app y latencia de PostgreSQL |
| `GET` | `/api/v1/tenants` | `HealthController@tenants` | Lista las entidades financieras activas |
| `POST` | `/api/v1/auth/login` | `AuthController@login` | Autentica y emite token Bearer Sanctum |
| `POST` | `/api/v1/auth/register` | `AuthController@register` | Registra usuario en un tenant activo y emite token Bearer (`201`) |

### Protegidos (`auth:sanctum` + `tenant` + `role`)
| Método | Ruta | Rol Mínimo | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/auth/me` | Todos | Usuario autenticado y tenant activo |
| `POST` | `/api/v1/auth/logout` | Todos | Revoca el token Bearer actual |
| `GET/POST/PUT/DELETE` | `/api/v1/users[/{id}]` | `admin` | CRUD completo de equipo y roles |
| `GET` | `/api/v1/products[/{id}]` | Todos | Consulta catálogo de productos |
| `POST/PUT/DELETE` | `/api/v1/products[/{id}]` | `admin` | Gestión de productos de crédito |
| `GET/POST/PUT` | `/api/v1/applicants[/{id}]` | Todos | Consulta, registro y edición de clientes |
| `DELETE` | `/api/v1/applicants/{id}` | `supervisor, admin` | Eliminación lógica (SoftDelete) de clientes |
| `GET` | `/api/v1/metrics` | Todos | KPIs del tenant cacheados por 30s |
| `GET/POST/PUT` | `/api/v1/applications[/{id}]` | Todos | CRUD de solicitudes (edición en estados no terminales) |
| `DELETE` | `/api/v1/applications/{id}` | `supervisor, admin` | SoftDelete de solicitud no desembolsada |
| `POST` | `/api/v1/applications/{id}/evaluate` | Todos | Ejecuta `EvaluateLoanRiskJob::dispatchSync` |
| `POST/PUT` | `/api/v1/applications/{id}/transition` | Todos (`supervisor, admin` para aprobar/rechazar) | Cambia estado validando `LoanStatus::canTransitionTo` |
| `POST` | `/api/v1/applications/{id}/disburse` | `supervisor, admin` | Ejecuta desembolso único y atómico (`201`) |

---

## 3. Ejemplos de Contratos JSON

### `POST /api/v1/applications`
**Request:**
```json
{
  "applicant_id": 1,
  "credit_product_id": 1,
  "requested_amount": 450,
  "term_months": 6,
  "purpose": "Capital de inventario",
  "evaluate_sync": true
}
```

**Response (`201 Created` via `LoanApplicationResource`):**
```json
{
  "data": {
    "id": 22,
    "tenant_id": 1,
    "reference_code": "CF-20261204-AB12",
    "requested_amount": 450,
    "term_months": 6,
    "interest_rate": 18.5,
    "estimated_monthly_payment": 78.83,
    "purpose": "Capital de inventario",
    "status": "under_review",
    "status_label": "Revisión Documental",
    "allowed_transitions": ["needs_info", "pending_approval", "approved", "rejected", "cancelled"],
    "risk_score": 830,
    "risk_tier": "low",
    "scoring_breakdown": {
      "base": 450,
      "dti_ratio": 0.413,
      "dti_factor": 90,
      "credit_history_months": 38,
      "history_factor": 150,
      "employment_type": "dependiente",
      "employment_factor": 100,
      "income_coverage_factor": 120,
      "final_score": 830
    },
    "applicant": { "...": "..." },
    "credit_product": { "...": "..." },
    "documents": [ "..." ],
    "workflow_logs": [ "..." ]
  }
}
```

### `POST /api/v1/applications/{application}/transition`
```json
{
  "to_status": "approved",
  "comment": "Expediente completo y capacidad de pago verificada."
}
```

### `POST /api/v1/applications/{application}/disburse`
**Request:**
```json
{
  "channel": "transferencia_inmediata",
  "destination_account": "CTA-2200000022"
}
```
**Response (`201 Created` via `DisbursementResource`):**
```json
{
  "message": "Desembolso ejecutado correctamente.",
  "data": {
    "id": 4,
    "amount": 450,
    "channel": "transferencia_inmediata",
    "destination_account": "CTA-2200000022",
    "transaction_reference": "TXN-20261204105500-A1B2C3",
    "disbursed_at": "2026-12-04T10:55:00+00:00"
  }
}
```
