# Architecture Decision Records (ADRs)

Registro cronológico de las decisiones arquitectónicas clave tomadas durante el diseño e implementación de **CrediFlow**.

| ID | Título | Estado | Impacto Principal |
|---|---|---|---|
| [ADR-001](ADR-001-multitenancy-single-db-global-scope.md) | Multi-Tenancy Single-Database con `TenantScope` | Aceptado | Aislamiento transparente por `tenant_id` y migraciones unificadas |
| [ADR-002](ADR-002-php-nativo-postgres-docker-latencia.md) | Runtime PHP 8.4 Nativo + PostgreSQL 16 en Docker | Aceptado | Elimina latencia al levantar en Windows manteniendo motor PG real |
| [ADR-003](ADR-003-maquina-estados-php-enums-lockforupdate.md) | Máquina de Estados con PHP Enums + `lockForUpdate()` | Aceptado | Previene transiciones ilegales y dobles desembolsos |
| [ADR-004](ADR-004-scoring-asincrono-laravel-queues.md) | Scoring Crediticio Asíncrono con Laravel Queues | Aceptado | Desacopla cálculo de riesgo con opción síncrona para demos/API |
| [ADR-005](ADR-005-cache-serializacion-segura-laravel-13.md) | Caché Serialization-Safe de Atributos en Laravel 13 | Aceptado | Previene `__PHP_Incomplete_Class` con `CACHE_STORE=database` |
