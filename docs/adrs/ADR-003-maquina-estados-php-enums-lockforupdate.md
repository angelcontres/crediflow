# ADR-003: Máquina de Estados Tipada con PHP 8.4 Enums y Bloqueo Pesimista (`lockForUpdate`)

- **Estado:** Aceptado
- **Fecha:** 2026-12-04

## Contexto
Un flujo de microcréditos es crítico en consistencia: no se puede aprobar una solicitud recién creada sin evaluación ni desembolsar dos veces un mismo crédito bajo peticiones concurrentes.

## Opciones Consideradas
1. **Validar estados con strings y `if/else` dispersos en controladores:** frágil, propenso a duplicación y sin garantía de concurrencia.
2. **Enum respaldado `LoanStatus` + `LoanWorkflowService` transaccional con `lockForUpdate()` (Elegida):** centraliza las transiciones válidas en el propio Enum (`allowedTransitions()`, `canTransitionTo()`) y serializa escrituras en base de datos.

## Decisión
- Definir `App\Enums\LoanStatus` con los 9 estados del dominio y sus transiciones permitidas.
- Centralizar toda mutación de estado en `LoanWorkflowService::transition()` y `disburse()` dentro de `DB::transaction()` con `LoanApplication::lockForUpdate()->findOrFail(...)`.
- Reforzar el desembolso único a nivel de esquema con `unique()` sobre `disbursements.loan_application_id`.
- Registrar cada transición en `workflow_logs` (relación polimórfica `morphs('loggable')`) calculando `duration_seconds` respecto a `status_changed_at`.

## Consecuencias
- **Positivas:** reglas de negocio 100% reutilizables entre API REST y Web MVC, imposibilidad de saltos ilegales (HTTP `422`) y protección real contra condiciones de carrera en desembolsos.
- **Negativas:** requiere que cualquier nuevo estado futuro actualice el mapa `allowedTransitions()` en `LoanStatus`.
