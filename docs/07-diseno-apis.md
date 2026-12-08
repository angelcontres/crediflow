# 07 — Diseño de APIs REST (`/api/v1`)

## 1. Convenciones Generales

- **Base URL:** `http://127.0.0.1:8000/api/v1`
- **Formato:** `application/json` (enviar `Accept: application/json`).
- **Identificación de Tenant:** header obligatorio **`X-Tenant: <slug>`** (alternativamente `?tenant=<slug>`) en todas las rutas protegidas por el middleware `tenant`.
- **Instrumentación de Latencia:** toda respuesta incluye el header **`X-Response-Time-Ms`** calculado por `MeasureLatency`.

### Códigos de Error Estándar
- **`404 Not Found`** (tenant faltante, inactivo o recurso perteneciente a otro tenant):
```json
{
  "message": "Tenant no encontrado o inactivo. Envíe el header X-Tenant válido."
}
```
- **`422 Unprocessable Entity`** (validación `FormRequest`, transición de estado inválida, documento rechazado al aprobar o doble desembolso):
```json
{
  "message": "Transición inválida de Revisión Documental (under_review) a Desembolsada (disbursed).",
  "errors": {
    "status": [
      "Transición inválida de Revisión Documental (under_review) a Desembolsada (disbursed)."
    ]
  }
}
```

---

## 2. Catálogo de Endpoints (12 Rutas)

### Públicos (Sin `X-Tenant`)
| Método | Ruta | Controlador | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/health` | `HealthController@health` | Verifica estado de la app y ejecuta `SELECT 1` midiendo `latency_ms` en PostgreSQL |
| `GET` | `/api/v1/tenants` | `HealthController@tenants` | Lista las entidades financieras activas |

#### Ejemplo `GET /api/v1/health`
```json
{
  "status": "healthy",
  "app": "CrediFlow",
  "database": {
    "connection": "pgsql",
    "status": "ok",
    "latency_ms": 38.24
  },
  "timestamp": "2026-12-04T10:55:24+00:00"
}
```

---

### Aislados por Tenant (Requieren `X-Tenant`)

| Método | Ruta | Controlador | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/products` | `CreditProductController@index` | Lista productos crediticios activos del tenant |
| `GET` | `/api/v1/applicants` | `ApplicantController@index` | Lista paginada (20) de solicitantes del tenant |
| `POST` | `/api/v1/applicants` | `ApplicantController@store` | Registra un solicitante (`201`) |
| `GET` | `/api/v1/metrics` | `LoanApplicationController@metrics` | KPIs del tenant cacheados por 30s |
| `GET` | `/api/v1/applications` | `LoanApplicationController@index` | Lista paginada (15) con filtro opcional `?status=` |
| `POST` | `/api/v1/applications` | `LoanApplicationController@store` | Crea solicitud + 3 documentos + log + encola scoring (`201`) |
| `GET` | `/api/v1/applications/{application}` | `LoanApplicationController@show` | Detalle completo con solicitante, documentos, desembolso y bitácora |
| `POST` | `/api/v1/applications/{application}/evaluate` | `LoanApplicationController@evaluate` | Ejecuta `EvaluateLoanRiskJob::dispatchSync` |
| `POST` | `/api/v1/applications/{application}/transition` | `LoanApplicationController@transition` | Cambia estado validando `LoanStatus::canTransitionTo` |
| `POST` | `/api/v1/applications/{application}/disburse` | `LoanApplicationController@disburse` | Ejecuta desembolso único y atómico (`201`) |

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
