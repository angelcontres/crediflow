# 08 — Diseño UI/UX (Landing Ryoku + Portal Autoservicio + Workspace Sidebar)

## 1. Arquitectura Visual Dual

El layout principal ([resources/views/layouts/app.blade.php](../resources/views/layouts/app.blade.php)) implementa dos modos visuales optimizados según el contexto:

1. **Modo Público / Comercial (`/`, `/solicitar`, `/seguimiento`, `/login`, `/register`):**
   - Estética oscura industrial inspirada en **Ryoku.dev** con micro-animaciones estilo cyber-HUD (`#050609`, grilla en perspectiva, partículas interactivas en `<canvas>`, aura de cursor, selector de 4 temas *Jade / Sakura / Cyber / Shogun*, Bento Grid, Showcase Dual, Simulador radial SVG y FAQ interactivo).
   - Header flotante con navegación directa a **Solicitar Crédito**, **Consultar Estado**, **Simulador**, **Iniciar Sesión** y **Crear Cuenta**.
   - Respeta estrictamente `prefers-reduced-motion`.
2. **Modo Portal del Cliente Autenticado (`/mi-cuenta` — Sin Tenant):**
   - Sidebar oscuro dedicado con navegación por apartados sin recarga: **Bienvenida** (tarjeta *Aurora Glass* con saludo dinámico y medidor radial de Score), **Mis Créditos y Pagos** (cronograma cuota por cuota con fechas/estados, comprobante de desembolso, KYC y bitácora) y **Mi Perfil y Cédula** (apartado independiente).
   - Modal de solicitud rápida pre-llenado con los datos de la cuenta del cliente.
3. **Modo Workspace Operativo (`/t/{tenant}/*`):**
   - **Sidebar oscuro fijo (`268px`, colapsable en móvil)** con identidad *White-Label* sincronizada al `primary_color` del tenant activo, selector de entidad, secciones agrupadas (**Operación**, **Configuración**, **Accesos**), perfil de usuario con badge de rol RBAC y buscador rápido (`Ctrl+K`).
   - Área de contenido clara (`#f4f6f9`) con barra superior minimalista de contexto y latencia en tiempo real.
4. **Notificaciones Toast Flotantes Globales:**
   - Presentes en todo el sistema (`layouts/app.blade.php` y `client/dashboard.blade.php`) con entrada animada, barra de auto-cierre y soporte para éxito/error.

---

## 2. Módulos Web y Control RBAC en Interfaz

| Módulo | Ruta | Visibilidad / Acciones por Rol |
|---|---|---|
| **Landing Comercial** | `/` | Público (no expone entidades internas a invitados) |
| **Solicitud Pública** | `/solicitar` | Público — cotizador en vivo, selección de entidad/producto, evaluación inmediata |
| **Seguimiento Público** | `/seguimiento` | Público — consulta segura por código `CF-...` + cédula |
| **Portal Cliente** | `/mi-cuenta` | Exclusivo usuarios autenticados (`client` sin tenant o cualquier usuario) — Bienvenida, Pagos y Perfil |
| **Panel y Cartera** | `/t/{tenant}` | Todos los roles del tenant |
| **Clientes (CRUD)** | `/t/{tenant}/applicants` | Crear/editar: todos · Eliminar: `supervisor`, `admin` |
| **Productos (CRUD)** | `/t/{tenant}/products` | Ver: todos · Crear/editar/eliminar: `admin` |
| **Equipo y Roles (CRUD)** | `/t/{tenant}/users` | Exclusivo `admin` (oculto en Sidebar y protegido con `403`) |
| **Expediente de Crédito** | `/t/{tenant}/applications/{id}` | Editar/KYC/Scoring: todos · Aprobar/Rechazar/Desembolsar/Eliminar: `supervisor`, `admin` |

---

## 3. Semántica Cromática de Estados y Riesgo

Definida directamente en `LoanStatus::badgeClasses()`, `RiskTier::badgeClasses()` y `DocumentStatus::badgeClasses()`:

| Dominio | Valor | Paleta Tailwind | Significado Visual |
|---|---|---|---|
| **LoanStatus** | `submitted` / `scoring` | `slate` / `indigo` | Recibida / En cálculo automático |
| | `under_review` / `needs_info` | `sky` / `amber` | Revisión analista / Subsanación |
| | `pending_approval` | `purple` | Escalamiento a comité |
| | `approved` / `disbursed` | `emerald` / `teal` | Aprobada / Liquidada exitosamente |
| | `rejected` / `cancelled` | `rose` / `zinc` | Denegada / Cancelada |
| **RiskTier** | `low` / `medium` / `high` | `emerald` / `amber` / `rose` | Semáforo de riesgo crediticio |
| **DocumentStatus** | `pending` / `verified` / `rejected` | `slate` / `emerald` / `rose` | Estado de verificación documental |
