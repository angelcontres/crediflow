# ADR-004: Scoring Crediticio Desacoplado con Laravel Queues (`EvaluateLoanRiskJob`)

- **Estado:** Aceptado
- **Fecha:** 2026-12-04

## Contexto
La evaluación de riesgo crediticio involucra cálculos de DTI, historial, cobertura y enrutamiento por políticas de cada tenant. Si en un flujo real se integran burós externos, bloquear la petición HTTP inicial degradaría la latencia percibida por el usuario.

## Opciones Consideradas
1. **Ejecutar siempre el scoring de forma síncrona dentro del `POST /applications`:** simple, pero acopla la latencia HTTP al tiempo del motor de riesgo.
2. **Cola de trabajos `EvaluateLoanRiskJob` con soporte opcional de ejecución síncrona (Elegida):** `createApplication()` despacha `EvaluateLoanRiskJob` a `QUEUE_CONNECTION=database`, mientras la API (`evaluate_sync: true` / `POST .../evaluate`) y el formulario Web permiten ejecutarlo de inmediato con `dispatchSync()` cuando se requiera respuesta instantánea en demos.

## Decisión
- Implementar `App\Jobs\EvaluateLoanRiskJob` (`ShouldQueue`) con idempotencia (`if ($application->status !== LoanStatus::SUBMITTED) return;`).
- Establecer `TenantContext` al inicio del Job y limpiarlo siempre en `finally`.

## Consecuencias
- **Positivas:** demuestra manejo real de colas asíncronas en Laravel manteniendo baja la latencia del endpoint de creación, y ofrece modo inmediato para presentaciones en vivo sin necesidad de levantar un worker aparte si no se desea.
