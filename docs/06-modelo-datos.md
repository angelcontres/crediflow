# 06 — Modelo de Datos (PostgreSQL 16 + Eloquent ORM)

## 1. Diagrama Entidad-Relación (`erDiagram`)

```mermaid
erDiagram
    TENANTS ||--o{ USERS : employs
    TENANTS ||--o{ APPLICANTS : owns
    TENANTS ||--o{ CREDIT_PRODUCTS : offers
    TENANTS ||--o{ LOAN_APPLICATIONS : manages
    TENANTS ||--o{ APPLICATION_DOCUMENTS : scopes
    TENANTS ||--o{ DISBURSEMENTS : scopes
    TENANTS ||--o{ WORKFLOW_LOGS : audits

    APPLICANTS ||--o{ LOAN_APPLICATIONS : submits
    CREDIT_PRODUCTS ||--o{ LOAN_APPLICATIONS : configures
    USERS ||--o{ LOAN_APPLICATIONS : assigned_to
    LOAN_APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : requires
    LOAN_APPLICATIONS ||--o| DISBURSEMENTS : settles
    LOAN_APPLICATIONS ||--o{ WORKFLOW_LOGS : logs_polymorphic
    USERS ||--o{ APPLICATION_DOCUMENTS : verifies
    USERS ||--o{ DISBURSEMENTS : processes
    USERS ||--o{ WORKFLOW_LOGS : triggers

    TENANTS {
        bigint id PK
        string name
        string slug UK
        string primary_color
        json settings
        boolean is_active
    }

    USERS {
        bigint id PK
        bigint tenant_id FK "nullable (clientes sin tenant)"
        string name
        string email UK
        string document_number "nullable, indexed"
        string role "client|analyst|supervisor|admin"
        string password
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
    }

    APPLICANTS {
        bigint id PK
        bigint tenant_id FK
        string document_number
        string full_name
        string email
        string phone
        decimal monthly_income
        decimal monthly_expenses
        string employment_type
        smallint credit_history_months
        timestamp deleted_at
    }

    CREDIT_PRODUCTS {
        bigint id PK
        bigint tenant_id FK
        string name
        string code
        decimal min_amount
        decimal max_amount
        decimal annual_interest_rate
        smallint min_term_months
        smallint max_term_months
        boolean is_active
    }

    LOAN_APPLICATIONS {
        bigint id PK
        bigint tenant_id FK
        string reference_code
        bigint applicant_id FK
        bigint credit_product_id FK
        bigint assigned_to FK
        decimal requested_amount
        smallint term_months
        decimal interest_rate
        decimal estimated_monthly_payment
        string purpose
        string status
        smallint risk_score
        string risk_tier
        json scoring_breakdown
        timestamp status_changed_at
        timestamp deleted_at
    }

    APPLICATION_DOCUMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint loan_application_id FK
        string document_type
        string file_reference
        string status
        bigint verified_by FK
        timestamp verified_at
        text notes
    }

    DISBURSEMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint loan_application_id FK
        decimal amount
        string channel
        string destination_account
        string transaction_reference UK
        bigint processed_by FK
        timestamp disbursed_at
    }

    WORKFLOW_LOGS {
        bigint id PK
        bigint tenant_id FK
        string loggable_type
        bigint loggable_id
        string from_status
        string to_status
        bigint actor_id FK
        string actor_name
        text comment
        json metadata
        int duration_seconds
        timestamp created_at
    }
```

---

## 2. Diccionario de Datos

### `tenants`
| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | `bigserial` | `PK` | Identificador interno de la entidad |
| `name` | `varchar(255)` | `NOT NULL` | Nombre comercial de la entidad |
| `slug` | `varchar(255)` | `UNIQUE, NOT NULL` | Identificador URL y header `X-Tenant` |
| `primary_color` | `varchar(20)` | `DEFAULT '#0f766e'` | Color hex para theming Blade |
| `settings` | `json` | `NULLABLE` | `min_credit_score`, `auto_approve_max_amount`, `currency` |
| `is_active` | `boolean` | `DEFAULT true, INDEX` | Habilita o deshabilita el tenant |

### `applicants`
| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | `bigserial` | `PK` | Identificador del solicitante |
| `tenant_id` | `bigint` | `FK -> tenants(id) CASCADE` | Entidad propietaria |
| `document_number` | `varchar(40)` | `UNIQUE(tenant_id, document_number)` | Cédula / RUC / DNI único por tenant |
| `full_name` | `varchar(255)` | `NOT NULL` | Nombre completo |
| `email` | `varchar(255)` | `INDEX(tenant_id, email)` | Correo electrónico |
| `monthly_income` | `decimal(12,2)` | `NOT NULL` | Ingreso mensual bruto |
| `monthly_expenses` | `decimal(12,2)` | `NOT NULL` | Gastos mensuales declarados |
| `employment_type` | `varchar(40)` | `NOT NULL` | `formal`, `dependiente`, `independiente`, `informal` |
| `credit_history_months` | `smallint` | `DEFAULT 0` | Antigüedad crediticia en meses |
| `deleted_at` | `timestamp` | `NULLABLE` | Soft delete |

### `credit_products`
| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | `bigserial` | `PK` | Identificador del producto |
| `tenant_id` | `bigint` | `FK -> tenants(id) CASCADE` | Entidad propietaria |
| `name` | `varchar(255)` | `NOT NULL` | Nombre comercial |
| `code` | `varchar(40)` | `UNIQUE(tenant_id, code)` | Código interno del producto |
| `min_amount` / `max_amount` | `decimal(12,2)` | `NOT NULL` | Rango permitido de monto |
| `annual_interest_rate` | `decimal(5,2)` | `NOT NULL` | Tasa nominal anual (%) |
| `min_term_months` / `max_term_months` | `smallint` | `NOT NULL` | Rango de plazo en meses |

### `loan_applications`
| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | `bigserial` | `PK` | Identificador de la solicitud |
| `tenant_id` | `bigint` | `FK -> tenants(id) CASCADE` | Entidad propietaria |
| `reference_code` | `varchar(40)` | `UNIQUE(tenant_id, reference_code)` | Código legible (`CF-...`) |
| `applicant_id` | `bigint` | `FK -> applicants(id) CASCADE` | Solicitante |
| `credit_product_id` | `bigint` | `FK -> credit_products(id) RESTRICT` | Producto elegido |
| `assigned_to` | `bigint` | `FK -> users(id) SET NULL` | Analista o supervisor asignado |
| `requested_amount` | `decimal(12,2)` | `NOT NULL` | Monto solicitado |
| `term_months` | `smallint` | `NOT NULL` | Plazo solicitado |
| `interest_rate` | `decimal(5,2)` | `NOT NULL` | Tasa congelada al momento de originación |
| `estimated_monthly_payment` | `decimal(12,2)` | `NOT NULL` | Cuota mensual calculada |
| `status` | `varchar(32)` | `DEFAULT 'submitted'` | Estado actual (`LoanStatus`) |
| `risk_score` / `risk_tier` | `smallint` / `varchar(16)` | `NULLABLE` | Puntaje (0–1000) y nivel (`RiskTier`) |
| `scoring_breakdown` | `json` | `NULLABLE` | Desglose explicable del cálculo |
| `status_changed_at` | `timestamp` | `NULLABLE` | Marca temporal del último cambio de estado |

### `application_documents`, `disbursements` y `workflow_logs`
- **`application_documents`**: soporta verificación individual (`pending`, `verified`, `rejected`), referencia a `verified_by` y `notes`.
- **`disbursements`**: relación 1:1 estricta con `loan_applications` mediante `UNIQUE(loan_application_id)` y `UNIQUE(transaction_reference)`.
- **`workflow_logs`**: tabla polimórfica (`loggable_type`, `loggable_id`) con `duration_seconds`, `actor_id`, `actor_name`, `comment` y `metadata` JSON.

---

## 3. Estrategia de Índices Compuestos Multi-Tenant

Todos los índices clave colocan **`tenant_id` como primera columna**, alineándose con el filtro automático `WHERE tenant_id = ?` de `TenantScope`:
- `(tenant_id, status, created_at)` en `loan_applications`: optimiza el tablero paginado y los conteos KPI por estado.
- `(tenant_id, applicant_id)` y `(tenant_id, assigned_to, status)` en `loan_applications`: optimiza consultas por cliente y carga de analistas.
- `(tenant_id, loan_application_id, status)` (`app_docs_tenant_app_status_idx`) en `application_documents`.
- `(tenant_id, disbursed_at)` en `disbursements`.
- `(tenant_id, loggable_type, loggable_id, created_at)` (`workflow_logs_tenant_morph_idx`) en `workflow_logs`.
