# SDD — Software Design Document (CrediFlow)

## 1. Propósito
Este documento detalla el diseño interno orientado a objetos, la máquina de estados, las secuencias de ejecución críticas y los algoritmos financieros/riesgo de **CrediFlow**.

---

## 2. Diagrama de Clases de Dominio y Servicios

```mermaid
classDiagram
    class TenantContext {
        -Tenant? tenant
        +set(Tenant tenant) void
        +get() Tenant?
        +id() int?
        +clear() void
    }

    class Tenant {
        +int id
        +string name
        +string slug
        +string primary_color
        +array settings
        +bool is_active
        +setting(string key, mixed default) mixed
    }

    class LoanApplication {
        +int id
        +int tenant_id
        +string reference_code
        +decimal requested_amount
        +int term_months
        +decimal interest_rate
        +decimal estimated_monthly_payment
        +LoanStatus status
        +int? risk_score
        +RiskTier? risk_tier
        +array? scoring_breakdown
    }

    class LoanWorkflowService {
        -LoanCalculator calculator
        +createApplication(Tenant tenant, array data, User? actor) LoanApplication
        +transition(LoanApplication app, LoanStatus toStatus, User? actor, string? comment, array metadata) LoanApplication
        +verifyDocument(ApplicationDocument doc, DocumentStatus status, User? actor, string? notes) ApplicationDocument
        +disburse(LoanApplication app, array data, User? actor) Disbursement
        +getTenantMetrics(Tenant tenant) array
    }

    class LoanCalculator {
        +calculateMonthlyPayment(float principal, float annualRatePercent, int termMonths) float
        +calculateDtiRatio(float monthlyExpenses, float monthlyPayment, float monthlyIncome) float
    }

    class EvaluateLoanRiskJob {
        +int loanApplicationId
        +int tenantId
        +handle(TenantContext ctx, LoanWorkflowService workflow, LoanCalculator calc) void
    }

    class LoanStatus {
        <<enumeration>>
        SUBMITTED
        SCORING
        UNDER_REVIEW
        NEEDS_INFO
        PENDING_APPROVAL
        APPROVED
        DISBURSED
        REJECTED
        CANCELLED
        +allowedTransitions() array
        +canTransitionTo(LoanStatus next) bool
        +isTerminal() bool
    }

    Tenant "1" --> "*" LoanApplication : owns
    LoanApplication --> LoanStatus : status
    LoanWorkflowService --> LoanCalculator : uses
    LoanWorkflowService ..> LoanApplication : manages
    EvaluateLoanRiskJob --> LoanWorkflowService : transitions via
    EvaluateLoanRiskJob --> TenantContext : scopes
```

---

## 3. Máquina de Estados del Workflow (`LoanStatus`)

Definida estrictamente en `App\Enums\LoanStatus::allowedTransitions()`:

```mermaid
stateDiagram-v2
    [*] --> submitted : createApplication()
    submitted --> scoring : EvaluateLoanRiskJob
    submitted --> cancelled : Cancelación manual

    scoring --> under_review : Score >= min y monto <= tope
    scoring --> pending_approval : Score >= min y monto > tope
    scoring --> rejected : Score < min_credit_score

    under_review --> needs_info : Falta o falla documento
    under_review --> pending_approval : Escalar a comité
    under_review --> approved : Docs sin rechazo + Aprobación
    under_review --> rejected : Rechazo analista
    under_review --> cancelled : Cancelación

    needs_info --> under_review : Subsanación completada
    needs_info --> cancelled : Cancelación

    pending_approval --> approved : Comité aprueba
    pending_approval --> needs_info : Solicitar subsanación
    pending_approval --> rejected : Comité rechaza

    approved --> disbursed : disburse() atómico
    approved --> cancelled : Cancelación pre-desembolso

    disbursed --> [*]
    rejected --> [*]
    cancelled --> [*]
```

---

## 4. Diagramas de Secuencia

### 4.1 Originación y Evaluación de Scoring (`POST /api/v1/applications`)

```mermaid
sequenceDiagram
    participant C as Cliente / Browser
    participant M as ResolveTenant
    participant Ctrl as LoanApplicationController
    participant Svc as LoanWorkflowService
    participant DB as PostgreSQL 16
    participant Job as EvaluateLoanRiskJob

    C->>M: POST /api/v1/applications (X-Tenant: fintech-rayo)
    M->>DB: Consulta tenant (o lee Cache::remember)
    M->>Ctrl: TenantContext::set(tenant)
    Ctrl->>Svc: createApplication(tenant, validated)
    Svc->>DB: BEGIN TRANSACTION
    Svc->>DB: INSERT loan_applications (status=submitted)
    Svc->>DB: INSERT 3 application_documents (pending)
    Svc->>DB: INSERT workflow_logs (from=null, to=submitted)
    Svc->>DB: COMMIT
    Svc->>Job: dispatch(applicationId, tenantId)
    Ctrl-->>C: 201 Created + X-Response-Time-Ms

    Note over Job,DB: Ejecución Queue Worker o dispatchSync
    Job->>DB: lockForUpdate() -> status=scoring
    Job->>Job: Calcula DTI, historial, empleo, cobertura (0..1000)
    Job->>DB: UPDATE risk_score, risk_tier, scoring_breakdown
    Job->>DB: Transición a under_review / pending_approval / rejected + WorkflowLog
```

### 4.2 Aprobación y Desembolso Atómico (`POST .../disburse`)

```mermaid
sequenceDiagram
    participant A as Admin / Supervisor
    participant Svc as LoanWorkflowService
    participant DB as PostgreSQL 16

    A->>Svc: transition(app, APPROVED)
    Svc->>DB: BEGIN + SELECT ... FOR UPDATE
    Svc->>DB: Verifica no existan documentos REJECTED
    Svc->>DB: UPDATE status=approved + INSERT workflow_logs
    Svc->>DB: COMMIT

    A->>Svc: disburse(app, channel, destination_account)
    Svc->>DB: BEGIN + SELECT ... FOR UPDATE
    Svc->>DB: Verifica status == APPROVED y sin disbursement previo
    Svc->>DB: INSERT disbursements (UNIQUE loan_application_id, TXN-...)
    Svc->>DB: UPDATE status=disbursed + INSERT workflow_logs
    Svc->>DB: COMMIT
    Svc-->>A: 201 Created (DisbursementResource)
```

---

## 5. Algoritmos de Negocio

### 5.1 Amortización Francesa (`LoanCalculator::calculateMonthlyPayment`)
- Tasa mensual: `r = (annualInterestRate / 100) / 12`
- Si `r <= 0`: `cuota = round(principal / termMonths, 2)`
- En caso contrario: `cuota = round(principal * (r * (1 + r)^n) / ((1 + r)^n - 1), 2)`

### 5.2 Modelo de Scoring de Riesgo (`EvaluateLoanRiskJob`, 0–1000 puntos)
Partiendo de una base de **450 puntos**, se suman/restan 4 factores y se acota el resultado al intervalo `[0, 1000]`:
1. **Ratio DTI (`(monthly_expenses + estimated_monthly_payment) / monthly_income`):**
   - `<= 0.35`: `+180` | `<= 0.50`: `+90` | `<= 0.65`: `0` | `> 0.65`: `-140`
2. **Historial Crediticio (`credit_history_months`):**
   - `>= 36`: `+150` | `>= 12`: `+80` | `>= 6`: `+30` | `< 6`: `-40`
3. **Tipo de Empleo (`employment_type`):**
   - `formal` / `dependiente`: `+100` | `independiente`: `+60` | `informal`: `-30` | otro: `+20`
4. **Cobertura de Cuota (`netMonthlyIncome` vs `estimated_monthly_payment`):**
   - `>= 2.5x`: `+120` | `>= 1.5x`: `+60` | `>= 1.0x`: `+10` | `< 1.0x`: `-100`

Clasificación `RiskTier`:
- `>= 720`: `low` (Riesgo Bajo)
- `520–719`: `medium` (Riesgo Medio)
- `< 520`: `high` (Riesgo Alto)

---

## 6. Manejo de Errores y Transacciones
- Transición inválida o documento rechazado al aprobar → `ValidationException` (HTTP `422` en API, redirect con errores en Web).
- Recurso de otro tenant o tenant inválido → `ModelNotFoundException` / `ResolveTenant` (HTTP `404`).
- Cualquier falla dentro de `createApplication`, `transition` o `disburse` revierte la transacción completa en PostgreSQL.
