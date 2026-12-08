# ADR-005: Caché Serialization-Safe de Atributos del Tenant en Laravel 13

- **Estado:** Aceptado
- **Fecha:** 2026-12-04

## Contexto
Durante las pruebas en vivo contra PostgreSQL con `CACHE_STORE=database`, la primera petición (`GET /api/v1/applications`) guardó el modelo `App\Models\Tenant` en caché y funcionó (`200 OK`), pero la segunda petición (`GET /t/fintech-rayo`) falló con:
`TypeError: App\Support\TenantContext::set(): Argument #1 ($tenant) must be of type App\Models\Tenant, __PHP_Incomplete_Class given`.

Esto ocurrió porque **Laravel 13** configura por defecto `serializable_classes => false` (`allowed_classes => false`) al deserializar entradas del driver de caché `database` como medida de seguridad contra *PHP Object Injection*.

## Opciones Consideradas
1. **Habilitar `serializable_classes => true` globalmente en `config/cache.php`:** debilita la postura de seguridad por defecto de Laravel 13.
2. **Cachear únicamente los atributos planos (`?array`) y reconstruir el modelo con `newFromBuilder()` (Elegida):** mantiene intacta la protección de deserialización de Laravel 13 y evita el bug por completo.

## Decisión
En [ResolveTenant.php](../../app/Http/Middleware/ResolveTenant.php):
- Cachear `Tenant::query()->where('slug', $slug)->where('is_active', true)->first()?->getAttributes()`.
- Reconstruir el modelo cuando `$cached` es un arreglo mediante `(new Tenant())->newFromBuilder($cached)`.

## Consecuencias
- **Positivas:** caché en PostgreSQL 100% funcional sin abrir deserialización de clases arbitrarias, preservando los *casts* de `Tenant` (`settings => 'array'`, `is_active => 'boolean'`).
- **Negativas:** ninguna; las métricas en `LoanWorkflowService::getTenantMetrics()` ya cacheaban un arreglo asociativo plano.
