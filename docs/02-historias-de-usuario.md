# 02 — Historias de Usuario

## Épicas del Producto

| Épica | Descripción | Historias |
|---|---|---|
| **EP-01** | Gestión y Aislamiento Multi-Tenant | `HU-01`, `HU-02` |
| **EP-02** | Originación y Solicitantes | `HU-03`, `HU-04`, `HU-05` |
| **EP-03** | Scoring Automático y Enrutamiento | `HU-06`, `HU-07` |
| **EP-04** | Revisión Documental y Máquina de Estados | `HU-08`, `HU-09`, `HU-10` |
| **EP-05** | Desembolso Atómico, Auditoría y Observabilidad | `HU-11`, `HU-12` |

---

## Detalle de Historias de Usuario

### HU-01 — Seleccionar Entidad Financiera en el Portal (EP-01)
- **Prioridad:** Alta | **Estimación:** 2 pts | **Req:** `RF-01`, `RF-02`
- **Como** operador o evaluador del sistema,
- **Quiero** visualizar un portal inicial con todas las entidades financieras activas y sus métricas generales,
- **Para** ingresar al espacio de trabajo aislado de cada entidad sin configurar subdominios DNS.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** que existen 3 tenants activos sembrados (`Fintech Rayo`, `Cooperativa Andes`, `MicroFinanzas Sol`),
  - **Cuando** accedo a `GET /`,
  - **Entonces** veo una tarjeta por cada tenant con su color de marca, slug `X-Tenant`, conteo de solicitudes, solicitantes, productos y enlace a `/t/{slug}`.

### HU-02 — Aislamiento Automático de Cartera por Tenant (EP-01)
- **Prioridad:** Crítica | **Estimación:** 5 pts | **Req:** `RF-01`, `RNF-03`
- **Como** entidad financiera cliente de CrediFlow,
- **Quiero** que todas mis consultas API y Web estén estrictamente filtradas por mi `tenant_id`,
- **Para** garantizar que ninguna otra entidad pueda ver o alterar mis solicitudes de crédito.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** una solicitud con `id = X` perteneciente a `fintech-rayo`,
  - **Cuando** un cliente solicita `GET /api/v1/applications/X` con `X-Tenant: cooperativa-andes` o accede a `/t/cooperativa-andes/applications/X`,
  - **Entonces** el sistema responde `404 Not Found` y no expone ningún dato del otro tenant.
  - **Cuando** se omite el header `X-Tenant` o se envía un slug inactivo/inexistente en `/api/v1/applications`,
  - **Entonces** el sistema responde `404` en formato JSON.

### HU-03 — Registrar Solicitante en una Entidad (EP-02)
- **Prioridad:** Alta | **Estimación:** 3 pts | **Req:** `RF-03`
- **Como** analista de crédito o integrador API,
- **Quiero** registrar solicitantes con su cédula/documento, ingresos, gastos, tipo de empleo e historial,
- **Para** evaluar posteriormente su capacidad de pago en nuevas solicitudes.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** un `document_number` que ya existe en `fintech-rayo`,
  - **Cuando** intento registrar el mismo `document_number` en `fintech-rayo`,
  - **Entonces** la validación falla con código `422`.
  - **Cuando** registro ese mismo `document_number` en `cooperativa-andes`,
  - **Entonces** el registro se crea con éxito (`201 Created`) porque la unicidad es compuesta `(tenant_id, document_number)`.

### HU-04 — Consultar Catálogo de Productos del Tenant (EP-02)
- **Prioridad:** Media | **Estimación:** 2 pts | **Req:** `RF-04`
- **Como** integrador o analista,
- **Quiero** listar los productos crediticios activos de mi entidad con sus montos, plazos y tasas,
- **Para** presentar al cliente únicamente las líneas de crédito vigentes.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** que `Fintech Rayo` tiene 3 productos activos,
  - **Cuando** consulto `GET /api/v1/products` con `X-Tenant: fintech-rayo`,
  - **Entonces** recibo exclusivamente los productos activos cuyo `tenant_id` corresponde a `Fintech Rayo`.

### HU-05 — Crear Solicitud de Microcrédito con Cuota Estimada y Expediente (EP-02)
- **Prioridad:** Crítica | **Estimación:** 5 pts | **Req:** `RF-05`
- **Como** analista o cliente API,
- **Quiero** crear una solicitud eligiendo solicitante (existente o nuevo inline en Web), producto, monto, plazo y propósito,
- **Para** iniciar el flujo de trabajo con cálculo automático de cuota y checklist documental.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** un producto con rango `$100–$1,000` y plazo `3–12` meses,
  - **Cuando** envío una solicitud válida dentro de los límites,
  - **Entonces** se crea la solicitud en estado `submitted` con `estimated_monthly_payment` calculado por amortización francesa, 3 documentos `pending` (`id_card`, `income_proof`, `bank_statement`), 1 entrada inicial en `workflow_logs` y se despacha `EvaluateLoanRiskJob`.
  - **Cuando** el monto o plazo está fuera del rango del producto,
  - **Entonces** el sistema rechaza la petición con error de validación `422`.

### HU-06 — Evaluación Automática de Scoring de Riesgo (EP-03)
- **Prioridad:** Crítica | **Estimación:** 5 pts | **Req:** `RF-06`, `RNF-01`, `RNF-02`
- **Como** motor de riesgos,
- **Quiero** calcular de forma asíncrona (o síncrona opcional) un score entre `0` y `1000` con su desglose de factores,
- **Para** acelerar la respuesta HTTP al cliente y documentar objetivamente el riesgo de cada solicitud.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** una solicitud en estado `submitted`,
  - **Cuando** se ejecuta `EvaluateLoanRiskJob` (vía worker o `evaluate_sync=true` / `POST .../evaluate`),
  - **Entonces** el sistema transiciona `submitted → scoring`, calcula DTI, factor de historial, estabilidad laboral y cobertura de cuota, persiste `risk_score`, `risk_tier` (`low`, `medium`, `high`) y `scoring_breakdown`.

### HU-07 — Enrutamiento Automático según Políticas del Tenant (EP-03)
- **Prioridad:** Alta | **Estimación:** 3 pts | **Req:** `RF-07`
- **Como** supervisor de riesgos,
- **Quiero** que tras calcular el scoring la solicitud tome automáticamente la ruta definida por las reglas de mi entidad,
- **Para** rechazar perfiles inviables, escalar montos altos a comité y enviar el resto a revisión documental.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** un tenant con `min_credit_score = 520` y `auto_approve_max_amount = 600`,
  - **Cuando** el score resulta menor a `520`,
  - **Entonces** la solicitud pasa automáticamente a `rejected`.
  - **Cuando** el score es `>= 520` y el monto solicitado es `> 600`,
  - **Entonces** pasa a `pending_approval` (comité).
  - **Cuando** el score es `>= 520` y el monto es `<= 600`,
  - **Entonces** pasa a `under_review`.

### HU-08 — Verificar o Rechazar Documentos del Expediente (EP-04)
- **Prioridad:** Alta | **Estimación:** 3 pts | **Req:** `RF-09`
- **Como** analista de crédito,
- **Quiero** marcar cada documento requerido como `verified` o `rejected` con observaciones,
- **Para** controlar la completitud del expediente antes de la aprobación final.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** una solicitud no terminal con documentos pendientes,
  - **Cuando** verifico un documento desde el detalle Web,
  - **Entonces** se guarda su estado, marca temporal `verified_at` y notas opcionales.
  - **Cuando** al menos un documento está en `rejected`,
  - **Entonces** el sistema bloquea la transición hacia `approved` con error de validación.

### HU-09 — Ejecutar Transiciones Controladas de Estado (EP-04)
- **Prioridad:** Crítica | **Estimación:** 5 pts | **Req:** `RF-08`, `RNF-04`
- **Como** analista o supervisor,
- **Quiero** mover una solicitud únicamente hacia sus estados siguientes permitidos dejando un comentario,
- **Para** evitar saltos ilegales en el flujo (ej. desembolsar sin aprobar).
- **Criterios de Aceptación (Gherkin):**
  - **Dado** una solicitud en estado `under_review`,
  - **Cuando** intento pasarla directamente a `disbursed`,
  - **Entonces** el sistema devuelve `422 Unprocessable Entity` indicando transición inválida.
  - **Cuando** la paso a `approved` (sin documentos rechazados),
  - **Entonces** se actualiza `status`, `status_changed_at` y se guarda el log con la duración en segundos de la etapa anterior.

### HU-10 — Solicitar Subsanación y Retomar Revisión (EP-04)
- **Prioridad:** Media | **Estimación:** 2 pts | **Req:** `RF-08`
- **Como** analista o supervisor,
- **Quiero** enviar una solicitud a estado `needs_info` y retornarla a `under_review` cuando el cliente corrija los soportes,
- **Para** no rechazar definitivamente clientes recuperables.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** una solicitud en `under_review` o `pending_approval`,
  - **Cuando** la envío a `needs_info`,
  - **Entonces** queda habilitada la transición de retorno a `under_review` o `cancelled`.

### HU-11 — Ejecutar Desembolso Único y Atómico (EP-05)
- **Prioridad:** Crítica | **Estimación:** 5 pts | **Req:** `RF-10`, `RNF-04`
- **Como** administrador financiero,
- **Quiero** registrar el desembolso indicando canal (`transferencia_inmediata`, `ach`, `billetera_digital`) y cuenta destino,
- **Para** liquidar créditos aprobados garantizando que nunca se desembolse dos veces la misma solicitud.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** una solicitud en estado `approved` sin desembolso previo,
  - **Cuando** ejecuto `POST .../disburse` con datos válidos,
  - **Entonces** se crea un registro en `disbursements` con `transaction_reference` único (`TXN-...`), se transiciona la solicitud a `disbursed` y se registra en `workflow_logs`.
  - **Cuando** intento desembolsar por segunda vez la misma solicitud,
  - **Entonces** la petición es rechazada con `422`.

### HU-12 — Visualizar KPIs, Bitácora Cronológica y Latencia en Tiempo Real (EP-05)
- **Prioridad:** Alta | **Estimación:** 3 pts | **Req:** `RF-11`, `RF-12`, `RNF-02`, `RNF-05`
- **Como** gerente o evaluador técnico,
- **Quiero** consultar métricas cacheadas por entidad, filtros por etapa, timeline de auditoría y la latencia `X-Response-Time-Ms` / `/api/v1/health`,
- **Para** monitorear el desempeño operativo y técnico del sistema en tiempo real.
- **Criterios de Aceptación (Gherkin):**
  - **Dado** un tenant con solicitudes en distintas etapas,
  - **Cuando** visito `/t/{tenant}` o `GET /api/v1/metrics`,
  - **Entonces** obtengo totales por estado, capital desembolsado, score promedio y jobs en cola, junto con el header `X-Response-Time-Ms`.
