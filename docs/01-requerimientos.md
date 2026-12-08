# 01 — Especificación de Requerimientos (SRS)

## 1. Propósito y Alcance del Sistema

**CrediFlow** resuelve el procesamiento integral de flujos de trabajo de originación y desembolso de microcréditos en un entorno **multi-tenant** (*Single-Database* con aislamiento lógico estricto). Permite que múltiples entidades financieras independientes (fintechs, cooperativas, microfinancieras) operen sobre la misma plataforma Laravel manteniendo sus solicitantes, productos financieros, reglas de scoring, expedientes y desembolsos completamente aislados.

El sistema expone dos interfaces sobre una misma capa de servicios de dominio:
1. **API REST JSON (`/api/v1/*`)**: orientada a integraciones externas, apps móviles o pruebas con `curl`/Postman usando el header `X-Tenant`.
2. **Panel Web MVC en Blade (`/`, `/t/{tenant}/*`)**: interfaz operativa en vivo para demostrar el patrón MVC de Laravel de extremo a extremo.

---

## 2. Actores y Roles

| Actor / Rol | Código (`UserRole`) | Responsabilidades |
|---|---|---|
| **Administrador de Entidad** | `admin` | Gestiona configuración de la entidad, supervisa KPIs y ejecuta desembolsos finales. |
| **Supervisor de Riesgo / Comité** | `supervisor` | Evalúa solicitudes que superan el tope automático (`pending_approval`), aprueba o rechaza créditos. |
| **Analista de Crédito** | `analyst` | Registra solicitudes, verifica/rechaza documentos del expediente y solicita subsanaciones (`needs_info`). |
| **Motor de Scoring Asíncrono** | *(Job `EvaluateLoanRiskJob`)* | Calcula el score crediticio (0–1000) y enruta automáticamente la solicitud tras su creación. |
| **Cliente Integrador API** | *(Consumidor REST)* | Consume los endpoints `/api/v1/*` identificando la entidad con el encabezado `X-Tenant`. |

---

## 3. Requerimientos Funcionales (`RF`)

| ID | Nombre | Descripción Detallada |
|---|---|---|
| **RF-01** | Resolución y Aislamiento Multi-Tenant | El sistema debe identificar el tenant activo en cada petición web (`/t/{tenant}`) o API (`X-Tenant` / `?tenant=`), validar que esté activo y aislar automáticamente todas las consultas y creaciones de modelos Eloquent mediante `TenantScope` y `BelongsToTenant`. |
| **RF-02** | Portal Directorio de Tenants | El sistema debe mostrar en `/` el listado de entidades activas con sus contadores de solicitudes, solicitantes y productos, además de sus parámetros de riesgo (`min_credit_score`, `auto_approve_max_amount`). |
| **RF-03** | Gestión de Solicitantes | Permitir listar y crear solicitantes (`applicants`) con validación de unicidad de `document_number` dentro del mismo tenant, registrando ingresos mensuales, gastos, tipo de empleo (`formal`, `dependiente`, `independiente`, `informal`) e historial crediticio en meses. |
| **RF-04** | Catálogo de Productos Crediticios por Tenant | Cada entidad debe exponer únicamente sus productos activos (`credit_products`) con límites propios de monto (`min_amount`, `max_amount`), plazo (`min_term_months`, `max_term_months`) y tasa anual (`annual_interest_rate`). |
| **RF-05** | Originación de Solicitud y Cálculo Financiero | Al crear una solicitud (`loan_applications`), validar que monto y plazo pertenezcan al rango del producto del tenant, calcular la cuota mensual estimada mediante amortización francesa, generar un código único `CF-YYYYMMDD-XXXX`, crear 3 documentos iniciales (`id_card`, `income_proof`, `bank_statement`) y registrar el log inicial en `workflow_logs`. |
| **RF-06** | Scoring Crediticio Automático (0–1000) | Ejecutar `EvaluateLoanRiskJob` (en cola `database` o síncrono bajo demanda) calculando el score basado en DTI, historial crediticio, tipo de empleo y cobertura de cuota, asignando `RiskTier` (`low`, `medium`, `high`) y guardando `scoring_breakdown`. |
| **RF-07** | Enrutamiento Automático Post-Scoring | Según `settings` del tenant: si `risk_score < min_credit_score` pasar a `rejected`; si `requested_amount > auto_approve_max_amount` escalar a `pending_approval`; en otro caso enviar a `under_review`. |
| **RF-08** | Máquina de Estados del Workflow | Controlar las transiciones de `LoanStatus` (`submitted`, `scoring`, `under_review`, `needs_info`, `pending_approval`, `approved`, `disbursed`, `rejected`, `cancelled`), rechazando con HTTP `422` cualquier transición no permitida. |
| **RF-09** | Verificación Documental con Regla de Bloqueo | Permitir marcar cada documento como `verified`, `rejected` o `pending` registrando verificador, fecha y notas. Impedir aprobar (`approved`) una solicitud si existe al menos un documento en estado `rejected`. |
| **RF-10** | Desembolso Atómico Anti-Duplicidad | Permitir desembolsar solicitudes únicamente en estado `approved`, generando un registro único en `disbursements` (`transaction_reference` único y `loan_application_id` único en BD), usando bloqueo pesimista `lockForUpdate()` y transicionando el crédito a `disbursed`. |
| **RF-11** | Bitácora Polimórfica de Auditoría | Registrar cada cambio de estado en `workflow_logs` (`from_status`, `to_status`, `actor_id`, `actor_name`, `comment`, `metadata`, `duration_seconds`) para medir el tiempo invertido en cada etapa. |
| **RF-12** | Métricas y Tablero Operativo por Tenant | Calcular y mostrar KPIs por entidad (total de solicitudes, conteo por estado, monto total desembolsado, score promedio y jobs pendientes en cola) con filtrado por estado en Web y API. |

---

## 4. Requerimientos No Funcionales (`RNF`)

| ID | Categoría | Criterio Medible / Implementación |
|---|---|---|
| **RNF-01** | **Latencia al Levantar (Boot Latency)** | El runtime PHP 8.4 se ejecuta de forma nativa en Windows evitando la sobrecarga de I/O de volúmenes montados en Docker; solo PostgreSQL 16 corre en contenedor (`crediflow-postgres`). Las vistas Blade usan Tailwind vía CDN sin requerir compilación previa de Vite para arrancar. |
| **RNF-02** | **Latencia en Tiempo de Ejecución** | Todas las respuestas Web y API deben medir e incluir el header `X-Response-Time-Ms`. Se aplican índices compuestos `(tenant_id, status, created_at)`, *Eager Loading* (`with(...)`), caché por tenant de 300s (`ResolveTenant`) y caché de métricas de 30s (`LoanWorkflowService`). |
| **RNF-03** | **Aislamiento Estricto Multi-Tenant** | Ninguna petición de un tenant `A` puede listar, consultar, crear o modificar registros pertenecientes a un tenant `B`; los intentos cruzados por ID deben devolver `404 Not Found`. El contexto se limpia en `ResolveTenant::terminate()`. |
| **RNF-04** | **Consistencia y Concurrencia** | Las transiciones de estado y desembolsos se ejecutan dentro de `DB::transaction()` con `lockForUpdate()`, evitando condiciones de carrera y dobles desembolsos tanto a nivel de aplicación como por restricción `UNIQUE` en PostgreSQL. |
| **RNF-05** | **Observabilidad de BD** | El endpoint `GET /api/v1/health` debe verificar conectividad real con PostgreSQL (`SELECT 1`) y reportar `latency_ms`. |
| **RNF-06** | **Seguridad de Caché en Laravel 13** | El middleware `ResolveTenant` no serializa objetos Eloquent en caché `database` (donde `allowed_classes => false`), sino arreglos planos hidratados vía `newFromBuilder()`, previniendo errores `__PHP_Incomplete_Class`. |
| **RNF-07** | **Trazabilidad y Auditoría** | Ninguna transición de estado puede ocurrir sin generar una entrada cronológica en `workflow_logs`. |
| **RNF-08** | **Calidad y Verificabilidad** | La suite de pruebas automatizadas (`php artisan test`) debe validar aislamiento multi-tenant, máquina de estados, reglas documentales, desembolso atómico y vistas MVC en memoria (`sqlite :memory:`) en menos de 5 segundos. |
