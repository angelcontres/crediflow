# 08 — Diseño UI/UX (Panel Web MVC en Blade)

## 1. Principios de Diseño

1. **Identidad White-Label Multi-Tenant:** el layout base (`resources/views/layouts/app.blade.php`) adapta dinámicamente el borde superior, el avatar del logotipo (`CF`), la barra de progreso de scoring y los botones primarios al `primary_color` del tenant activo, reduciendo el riesgo de operar por error en otra entidad.
2. **Transparencia de Flujo y Latencia:** tanto la etapa actual como las transiciones válidas se presentan de forma explícita; el footer muestra en tiempo real la latencia de renderizado backend en milisegundos.
3. **Cero Latencia de Compilación en Desarrollo:** se utiliza Tailwind CSS vía CDN para mantener un flujo instantáneo al levantar `php artisan serve` sin requerir procesos Node/Vite paralelos.

---

## 2. Sistema de Identidad por Tenant

| Entidad | Color Primario | Uso en UI |
|---|---|---|
| **Fintech Rayo** | `#2563eb` (Azul) | Barra superior, botón `+ Nueva Solicitud`, puntos de bitácora |
| **Cooperativa Andes** | `#0f766e` (Verde Teal) | Barra superior, botón `+ Nueva Solicitud`, puntos de bitácora |
| **MicroFinanzas Sol** | `#d97706` (Ámbar) | Barra superior, botón `+ Nueva Solicitud`, puntos de bitácora |

---

## 3. Semántica Cromática de Estados y Riesgo

Definida directamente en `LoanStatus::badgeClasses()`, `RiskTier::badgeClasses()` y `DocumentStatus::badgeClasses()`:

| Dominio | Valor | Paleta Tailwind | Significado Visual |
|---|---|---|---|
| **LoanStatus** | `submitted` | `slate` | Recién ingresada, en espera |
| | `scoring` | `indigo` | En cálculo automático |
| | `under_review` | `sky` | Revisión activa por analista |
| | `needs_info` | `amber` | Atención requerida / subsanación |
| | `pending_approval` | `purple` | Escalamiento a comité |
| | `approved` | `emerald` | Lista para desembolso |
| | `disbursed` | `teal` | Liquidada exitosamente |
| | `rejected` | `rose` | Denegada |
| | `cancelled` | `zinc` | Cancelada (terminal neutra) |
| **RiskTier** | `low` / `medium` / `high` | `emerald` / `amber` / `rose` | Semáforo de riesgo crediticio |
| **DocumentStatus** | `pending` / `verified` / `rejected` | `slate` / `emerald` / `rose` | Estado de verificación documental |

---

## 4. Arquitectura de Layout y Responsividad

- **Contenedor:** `max-w-7xl mx-auto` con padding adaptable (`px-4 sm:px-6 lg:px-8`).
- **Grids adaptables:**
  - **Portal (`/`):** `grid-cols-1 md:grid-cols-3` para las tarjetas de entidades.
  - **KPIs del Dashboard (`/t/{tenant}`):** `grid-cols-2 lg:grid-cols-4` + tabla con `overflow-x-auto` para dispositivos móviles.
  - **Detalle del Crédito (`/t/{tenant}/applications/{id}`):** `grid-cols-1 lg:grid-cols-3` (2 columnas para ficha financiera, scoring, documentos y acciones; 1 columna lateral fija para la bitácora cronológica de auditoría).
- **Heurísticas de Usabilidad aplicadas:**
  - *Prevención de errores:* solo se renderizan botones para `allowedTransitions()`, el formulario de desembolso solo aparece cuando `status === approved`, y la vista `create` alterna entre solicitante existente y registro rápido sin recargar la página.
  - *Visibilidad del estado del sistema:* alertas `session('success')` y bloque `$errors->any()` en la parte superior del `<main>`, más badge de latencia en el footer.
