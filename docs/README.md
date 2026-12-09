# Documentación Técnica — CrediFlow

**CrediFlow** es un motor backend multi-tenant desarrollado en **Laravel 13 (PHP 8.4)** sobre **PostgreSQL 16 (Docker)** para gestionar de punta a punta el flujo de originación, scoring automático de riesgo, verificación documental, aprobación por comité y desembolso atómico de microcréditos.

Esta carpeta reúne la documentación de ingeniería de software del proyecto, alineada al código real del repositorio.

---

## Índice de Documentos

| # | Documento | Propósito | Enlace |
|---|---|---|---|
| 01 | **Especificación de Requerimientos** | Alcance, actores, requerimientos funcionales (`RF-01`–`RF-12`) y no funcionales (`RNF-01`–`RNF-08`) | [01-requerimientos.md](01-requerimientos.md) |
| 02 | **Historias de Usuario** | 5 épicas y 12 historias (`HU-01`–`HU-12`) con criterios de aceptación Gherkin | [02-historias-de-usuario.md](02-historias-de-usuario.md) |
| 03 | **Matriz de Trazabilidad** | Trazabilidad bidireccional `RF/RNF → HU → ADR → Código → Rutas → Tests` | [03-matriz-trazabilidad.md](03-matriz-trazabilidad.md) |
| 04 | **Prototipo y Wireframes** | Flujo de navegación y wireframes ASCII de las 4 vistas MVC | [04-prototipo-wireframes.md](04-prototipo-wireframes.md) |
| 05 | **SAD (Software Architecture Document)** | Diagramas C4 (Contexto, Contenedores, Componentes), Sanctum, Multi-Tenancy, RBAC y latencia | [05-sad.md](05-sad.md) |
| — | **ADRs (Architecture Decision Records)** | 5 registros de decisiones arquitectónicas clave | [adrs/README.md](adrs/README.md) |
| — | **SDD (Software Design Document)** | Diagrama de clases, máquina de estados, secuencias y algoritmos financieros/scoring | [sdd/SDD-crediflow.md](sdd/SDD-crediflow.md) |
| 06 | **Modelo de Datos** | Diagrama Entidad-Relación (`erDiagram`), 13 migraciones, Sanctum y estrategia de índices | [06-modelo-datos.md](06-modelo-datos.md) |
| 07 | **Diseño de APIs REST** | Contratos, Bearer Sanctum, `X-Tenant`, RBAC (`401`/`403`), CRUD completo `/api/v1/*` | [07-diseno-apis.md](07-diseno-apis.md) |
| 08 | **Diseño UI/UX** | Landing Ryoku, Portal Cliente `/mi-cuenta`, Sidebar operativo, RBAC en UI y Toasts | [08-diseno-ui-ux.md](08-diseno-ui-ux.md) |

---

## Entidades (Tenants) Pre-cargadas

| Entidad | Slug (`X-Tenant`) | Color Marca | Score Mínimo | Tope Revisión Estándar |
|---|---|---|---|---|
| **Fintech Rayo** | `fintech-rayo` | `#2563eb` | 520 pts | $600.00 |
| **Cooperativa Andes** | `cooperativa-andes` | `#0f766e` | 600 pts | $1,000.00 |
| **MicroFinanzas Sol** | `microfinanzas-sol` | `#d97706` | 550 pts | $800.00 |

## Cuenta Demo de Cliente Personal (Sin Tenant)

| Rol | Correo | Contraseña | Cédula Vinculada | Acceso |
|---|---|---|---|---|
| `client` (`tenant_id = null`) | `cliente@crediflow.test` | `password` | `17234011201` | `/mi-cuenta` |
