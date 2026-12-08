# 04 — Prototipo y Wireframes (Panel Web MVC)

## 1. Flujo de Navegación del Usuario

```mermaid
flowchart LR
    Portal["GET /<br/>Selector de Entidades"] -->|"Clic en Workspace"| Dash["GET /t/tenant<br/>Dashboard y KPIs"]
    Dash -->|"Botón + Nueva Solicitud"| Create["GET /t/tenant/applications/create<br/>Formulario de Originación"]
    Create -->|"POST Guardar y Evaluar"| Show["GET /t/tenant/applications/id<br/>Expediente, Scoring y Auditoría"]
    Dash -->|"Clic en Gestionar"| Show
    Show -->|"Verificar / Rechazar Docs"| Show
    Show -->|"Transición de Estado"| Show
    Show -->|"Ejecutar Desembolso"| Show
    Dash -->|"Selector de Tenant en Navbar"| Dash
```

---

## 2. Wireframes de Pantallas Implementadas

### Pantalla 1: Portal Multi-Tenant (`GET /`)

```text
+-----------------------------------------------------------------------------------+
| [CF] CrediFlow                                                       [● API Health]|
+-----------------------------------------------------------------------------------+
| [Multi-Tenant Workflow Engine]                                                    |
| Motor de Originar y Desembolsar Microcréditos                                     |
| Cada entidad opera con cartera, productos y reglas aisladas mediante TenantScope. |
|                                                                                   |
| +-----------------------+  +-----------------------+  +-----------------------+   |
| | ██████████ (#2563eb)  |  | ██████████ (#0f766e)  |  | ██████████ (#d97706)  |   |
| | Fintech Rayo   [Act.] |  | Cooperativa Andes[Act]|  | MicroFinanzas Sol[Act]|   |
| | X-Tenant: fintech-rayo|  | X-Tenant: coop.-andes |  | X-Tenant: microf.-sol |   |
| | [7 Sol] [6 Cli] [3 Pr]|  | [7 Sol] [6 Cli] [3 Pr]|  | [7 Sol] [6 Cli] [3 Pr]|   |
| | Score mín:    520 pts |  | Score mín:    600 pts |  | Score mín:    550 pts |   |
| | Tope auto:    $600.00 |  | Tope auto:  $1,000.00 |  | Tope auto:    $800.00 |   |
| | [ Entrar Workspace ->]|  | [ Entrar Workspace ->]|  | [ Entrar Workspace ->]|   |
| +-----------------------+  +-----------------------+  +-----------------------+   |
|                                                                                   |
| +-------------------------------------------------------------------------------+ |
| | Acceso vía API REST (Header X-Tenant)                                         | |
| | $ curl -H "Accept: application/json" -H "X-Tenant: fintech-rayo" ...          | |
| +-------------------------------------------------------------------------------+ |
+-----------------------------------------------------------------------------------+
| CrediFlow · Laravel 13 + PostgreSQL 16 (Docker)       [Latencia backend: 51.5 ms] |
+-----------------------------------------------------------------------------------+
```

---

### Pantalla 2: Dashboard del Tenant (`GET /t/{tenant}`)

```text
+-----------------------------------------------------------------------------------+
| [CF] CrediFlow / ● Fintech Rayo [fintech-rayo]   [Cambiar Tenant v] [● API Health]|
+-----------------------------------------------------------------------------------+
| Fintech Rayo                                                 [ + Nueva Solicitud ]|
| Pipeline de originación, scoring automático, verificación documental y desembolso.|
|                                                                                   |
| +------------------+ +------------------+ +------------------+ +----------------+ |
| | Total Solicitudes| | En Flujo Activo  | | Capital Desemb.  | | Score Promedio | |
| |        7         | |        4         | |     $950.00      | |    668 pts     | |
| +------------------+ +------------------+ +------------------+ +----------------+ |
|                                                                                   |
| Filtros: (Todas 7) (Recibida 1) (Revisión Doc 1) (Subsanación 1) (Comité 1) ...   |
|                                                                                   |
| +-------------------------------------------------------------------------------+ |
| | Código       | Solicitante      | Producto        |   Monto | Scoring | Estado| |
| |--------------|------------------|-----------------|---------|---------|-------| |
| | CF-RAYO-01   | Camila Mendoza   | Express 12m     | $950.00 | 810 Low | Desemb| |
| | CF-RAYO-02   | Mateo Villacís   | Capital 18m     | $1,400  | 765 Low | Aprob.| |
| | CF-RAYO-03   | Valentina Rojas  | Emprendedor 24m | $1,800  | 690 Med | Comité| |
| | ...          | ...              | ...             |     ... |     ... |   ... | |
| +-------------------------------------------------------------------------------+ |
+-----------------------------------------------------------------------------------+
```

---

### Pantalla 3: Nueva Solicitud (`GET /t/{tenant}/applications/create`)

```text
+-----------------------------------------------------------------------------------+
| <- Volver al tablero de Fintech Rayo                                              |
| Nueva Solicitud de Microcrédito                                                   |
|                                                                                   |
| +-------------------------------------------------------------------------------+ |
| | 1. Datos del Solicitante            [Solicitante existente] [+ Registrar nuevo]| |
| | Cliente: [ Camila Mendoza (17234011201) — Ingresos: $1,450.00 / 38m        v ] | |
| | (Al alternar a "+ Registrar nuevo", despliega grid 2 columnas: Nombre, Doc,   | |
| |  Email, Teléfono, Ingresos, Gastos, Tipo empleo, Historial en meses)          | |
| +-------------------------------------------------------------------------------+ |
|                                                                                   |
| +-------------------------------------------------------------------------------+ |
| | 2. Condiciones del Microcrédito                                               | |
| | Producto: [ Microcrédito Express ($100-$1,000 · 18.5% anual · 3-12m)       v ] | |
| | Monto solicitado ($): [ 500 ]      Plazo (meses): [ 12 ]                      | |
| | Propósito: [ Compra de mercadería e insumos para punto de venta             ] | |
| | [x] Ejecutar motor de scoring de inmediato (desmarcar = cola database)        | |
| +-------------------------------------------------------------------------------+ |
|                                           [ Cancelar ]  [ Registrar Solicitud ]   |
+-----------------------------------------------------------------------------------+
```

---

### Pantalla 4: Detalle, Scoring, Documentos y Auditoría (`GET /t/{tenant}/applications/{id}`)

```text
+-----------------------------------------------------------------------------------+
| <- Volver al tablero   CF-RAYO-02  [ Aprobada ]         ([Ejecutar Scoring Ahora])|
+-----------------------------------------------------------------------------------+
| +-- Columna Principal (2/3) ----------------------+ +-- Bitácora Auditoría (1/3)-+|
| | Resumen Crediticio y Solicitante                | | ● Recibida                 ||
| | [Monto $1400] [18m·15.25%] [Cuota $87.5] [Prod] | |   Sistema · 04/12 05:10    ||
| | Solicitante | Ingresos/Gastos | Perfil Laboral  | | ● Recibida -> Scoring (4s) ||
| +-------------------------------------------------+ |   Motor de Riesgo          ||
| | Motor de Scoring de Riesgo       [Riesgo Bajo]  | | ● Scoring -> Rev. Doc (2s) ||
| | 765 / 1000  [████████████████░░░░░░░]           | | ● Rev. Doc -> Aprobada     ||
| | [Base 450] [DTI +180] [Hist +150] [Cob +120]    | |   Supervisor (1850s)       ||
| +-------------------------------------------------+ |   "Documentación completa" ||
| | Expediente Documental                           | +----------------------------+|
| | - Documento de Identidad  [Verif] [Verif][Rech] |                              |
| | - Comprobante Ingresos    [Verif] [Verif][Rech] |                              |
| | - Extracto Bancario       [Verif] [Verif][Rech] |                              |
| +-------------------------------------------------+                              |
| | [Zona Desembolso Atómico (si status==approved)] |                              |
| | Canal: [Transferencia Inm. v] Cuenta: [CTA-...] |                              |
| | [ Desembolsar $1,400.00 ]                       |                              |
| | Transición: Comentario [________] [Pasar a:...] |                              |
| +-------------------------------------------------+                              |
+-----------------------------------------------------------------------------------+
```
