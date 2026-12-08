# ADR-001: Multi-Tenancy Single-Database con Global Scope (`TenantScope`)

- **Estado:** Aceptado
- **Fecha:** 2026-12-04

## Contexto
CrediFlow debe soportar múltiples entidades financieras (`Fintech Rayo`, `Cooperativa Andes`, `MicroFinanzas Sol`) manteniendo sus datos estrictamente separados y demostrando un manejo sólido de migraciones y Eloquent ORM en Laravel.

## Opciones Consideradas
1. **Base de datos separada por tenant:** máximo aislamiento físico, pero multiplica conexiones, complica migraciones dinámicas y aumenta la latencia al levantar y migrar.
2. **Esquemas PostgreSQL por tenant:** requiere cambiar `search_path` por petición y rompe compatibilidad directa con pruebas rápidas en SQLite `:memory:`.
3. **Single-Database con `tenant_id` + `TenantScope` (Elegida):** todas las tablas de negocio incluyen `tenant_id` indexado como parte de índices compuestos, aislado mediante `App\Models\Scopes\TenantScope` y el trait `BelongsToTenant`.

## Decisión
Implementar **Single-Database Multi-Tenancy** con:
- `ResolveTenant` middleware que resuelve por `/t/{tenant}` (Web) o `X-Tenant` (API) y limpia `TenantContext` en `terminate()`.
- `TenantScope` y `BelongsToTenant` aplicando `WHERE tenant_id = ?` y asignando `tenant_id` al crear registros.
- Resolución explícita de recursos (`Model::query()->findOrFail($id)`) dentro de controladores después de activarse `ResolveTenant`.

## Consecuencias
- **Positivas:** migraciones limpias en un solo esquema, compatibilidad 100% entre PostgreSQL 16 (producción/dev) y SQLite `:memory:` (tests), cero sobrecarga de pools de conexión.
- **Negativas / Mitigación:** cualquier consulta sin `TenantContext` activo (como comandos o seeders) no filtra automáticamente; se mitiga activando `TenantContext` dentro de `EvaluateLoanRiskJob` y validando pertenencia en `FormRequest` (`Rule::exists(...)->where('tenant_id', ...)`).
