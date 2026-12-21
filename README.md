# CrediFlow — Motor Multi-Tenant de Microcréditos en Laravel

Backend integral multi-tenant desarrollado en **Laravel 13 (PHP 8.4)** con **PostgreSQL 16 (Docker)** para procesar el ciclo completo de originación, scoring de riesgo, revisión documental y desembolso atómico de microcréditos. Incluye:
- **Landing Comercial Animada** (`/`) con estética Ryoku/Cyber-HUD, selector de 4 temas, showcase dual, simulador radial SVG y FAQ interactivo.
- **Portal del Cliente Autenticado Sin Tenant** (`/mi-cuenta`) con pantalla de bienvenida *Aurora Glass*, Sidebar propio por apartados (*Bienvenida*, *Mis Créditos y Pagos*, *Mi Perfil y Cédula*), cronograma de cuotas y solicitud en 1 clic.
- **Portal Público de Autoservicio** (`/solicitar` y `/seguimiento`) para solicitar microcréditos y consultar historial/estado sin cuenta.
- **Panel Operativo MVC con Sidebar** (`/t/{tenant}`) con CRUD completo de **Solicitudes, Clientes, Productos de Crédito y Equipo/Usuarios** + notificaciones Toast flotantes.
- **API REST Stateless (`/api/v1/*`)** protegida por cadena de middlewares **Laravel Sanctum (`auth:sanctum`) → Aislamiento Multi-Tenant (`tenant`) → Control de Acceso por Roles (`role`)**.

---

## Arquitectura Destacada

- **Seguridad en 3 Capas (Stateless + Multi-Tenant + RBAC):**
  - **Capa 1 (`auth:sanctum`):** Tokens Bearer emitidos en `/api/v1/auth/login` y `/api/v1/auth/register`, con rechazo automático `401 Unauthorized`.
  - **Capa 2 (`ResolveTenant` + `TenantContext` + `TenantScope`):** Aislamiento estricto por `tenant_id` en base de datos compartida; resuelve el tenant desde el token autenticado o ruta `/t/{tenant}` y rechaza intentos cruzados con `403 Forbidden`.
  - **Capa 3 (`EnsureUserHasRole` — alias `role`):** Control de acceso basado en roles (`client`, `analyst`, `supervisor`, `admin`) con emisión de `403 Forbidden` en API y Web.
- **Migraciones y Eloquent ORM:**
  - **13 migraciones** (incluyendo `personal_access_tokens` de Sanctum y `document_number` en `users` para clientes sin tenant) con llaves foráneas, `SoftDeletes`, índices compuestos `(tenant_id, status, created_at)`, restricción única anti-doble desembolso (`loan_application_id` único en `disbursements`) y tabla polimórfica `workflow_logs`.
  - Máquina de estados tipada con **PHP 8.4 Enums** (`LoanStatus`, `RiskTier`, `DocumentStatus`, `UserRole`).
- **Control de Latencia y Procesamiento Asíncrono:**
  - **PHP 8.4 nativo** + PostgreSQL 16 en Docker.
  - **Laravel Queues** (`EvaluateLoanRiskJob`) para scoring fuera del hilo HTTP.
  - **Eager Loading**, caché de resolución de tenants (`300s`) y métricas (`30s`), y middleware `MeasureLatency` (`X-Response-Time-Ms`).

---

## Arquitectura Docker Endurecida (Producción / Validación Cruzada)

```
Host (Máquina Anfitriona)
  │
  │  HTTP :8000 (Único puerto expuesto)
  ▼
┌─────────────────────────────────────────────────────────────────────┐
│ Red Privada Docker: crediflow_net (driver: bridge)                  │
│                                                                     │
│  ┌──────────────────┐        ┌──────────────────────────────────┐   │
│  │  app (Laravel)   │◄──────►│  postgres:16-alpine              │   │
│  │  user: appuser   │  DNS   │  expose: 5432 (cerrado al host)  │   │
│  │  port: 8000      │        │  vol: crediflow_pgdata           │   │
│  └────────┬─────────┘        └──────────────────────────────────┘   │
│           │                                                         │
│           │ DNS              ┌──────────────────────────────────┐   │
│           └─────────────────►│  redis:7-alpine                  │   │
│                              │  expose: 6379 (cerrado al host)  │   │
│  ┌──────────────────┐        │  vol: crediflow_redisdata        │   │
│  │  worker (Queues) │◄──────►└──────────────────────────────────┘   │
│  │  user: appuser   │  DNS                                          │
│  └──────────────────┘                                               │
└─────────────────────────────────────────────────────────────────────┘
```

### Despliegue en Máquina Limpia

1. Clonar el repositorio y entrar al directorio:
   ```powershell
   git clone https://github.com/angelcontres/crediflow.git
   cd crediflow
   ```
2. Crear `.env` a partir de `.env.example` y configurar `APP_KEY` y `POSTGRES_PASSWORD`/`DB_PASSWORD`:
   ```powershell
   copy .env.example .env
   ```
   *(Generar una `APP_KEY` válida de 32 bytes en base64 si está vacía, por ejemplo con `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"` o `openssl rand -base64 32`.)*
3. Construir y levantar la arquitectura completa:
   ```powershell
   docker compose up -d --build
   ```
4. Verificar estado saludable, usuario `non-root` y logs del worker:
   ```powershell
   docker compose ps
   docker compose exec -T app sh -c "whoami && id"
   docker compose exec -T worker sh -c "whoami && id"
   docker compose logs -f worker
   docker compose stats --no-stream
   ```

---

## Requisitos y Puesta en Marcha

### Opción 1 — Todo en 1 Solo Comando (Docker Compose)
Levanta **PostgreSQL 16 + App Laravel (`:8000`) + Queue Worker**, aplica automáticamente las **15 migraciones** y carga los **datos demo** sin pasos manuales:

```powershell
docker compose up -d --build
```

Abre `http://localhost:8000` (o `http://localhost:8000/api/docs`). Para correr las pruebas dentro del contenedor:
```powershell
docker compose exec app php artisan test
```

### Opción 2 — PHP Nativo + PostgreSQL en Docker
1. **Levantar PostgreSQL 16 en Docker (puerto 5434):**
   ```powershell
   docker compose up -d postgres
   ```

2. **Ejecutar migraciones y seeders (3 entidades demo: `fintech-rayo`, `cooperativa-andes`, `microfinanzas-sol`):**
   ```powershell
   php artisan migrate:fresh --seed
   ```

3. **Iniciar el servidor web y el worker de colas (en terminales separadas):**
   ```powershell
   php artisan serve
   php artisan queue:work
   ```

4. **Ejecutar la suite completa de pruebas automatizadas:**
   ```powershell
   php artisan test
   ```

---

## Endpoints Principales

### Web Público, Cliente Personal y Autenticación
- `GET /` — Landing comercial animada estilo Ryoku (con selector de tema, showcase dual, simulador y FAQ)
- `GET /solicitar` & `POST /solicitar` — Formulario público de solicitud de microcrédito (genera expediente, KYC, scoring y código `CF-...`)
- `GET /seguimiento` — Consulta pública de historial completo (`Cédula + Correo`) o rastreo rápido (`Código + Cédula`)
- `GET/POST /login`, `GET/POST /register` (3 modos: *Soy Cliente sin tenant*, *Unirme a Entidad* o *Nueva Entidad*), `POST /logout`
- `GET /mi-cuenta`, `POST /mi-cuenta/solicitar`, `PUT /mi-cuenta/perfil` — Portal autenticado del cliente (`tenant_id = null`, cuenta demo: `cliente@crediflow.test` / `password`)

### Workspace Operativo con Sidebar (`/t/{tenant}`)
- `GET /t/{tenant}` — Panel de cartera, KPIs y filtros por etapa
- `GET /t/{tenant}/applications/create` — Nueva solicitud (cliente existente o nuevo)
- `GET/PUT/DELETE /t/{tenant}/applications/{id}` — Expediente, edición, eliminación (`supervisor`/`admin`), scoring, KYC, transiciones y desembolso (`supervisor`/`admin`)
- `GET/POST/PUT/DELETE /t/{tenant}/applicants` — CRUD completo de Clientes
- `GET/POST/PUT/DELETE /t/{tenant}/products` — Catálogo y CRUD de Productos de Crédito (`admin` para mutaciones)
- `GET/POST/PUT/DELETE /t/{tenant}/users` — CRUD de Equipo y Roles (`admin`)
- `GET /t/{tenant}/export` — Exportación CSV de cartera

### API REST (`/api/v1`) — Stateless Bearer (Sanctum) + RBAC
```powershell
# 1. Healthcheck + latencia de PostgreSQL (público)
curl -s http://127.0.0.1:8000/api/v1/health

# 2. Login para obtener Bearer token
$res = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/v1/auth/login `
  -Headers @{ Accept = "application/json" } -ContentType "application/json" `
  -Body '{"email":"admin@fintech-rayo.test","password":"password"}'

# 3. Consultar solicitudes (el tenant se resuelve automáticamente desde el token)
Invoke-RestMethod -Uri http://127.0.0.1:8000/api/v1/applications `
  -Headers @{ Accept = "application/json"; Authorization = "Bearer $($res.access_token)" }
```

---

## Documentación Técnica

La documentación completa de ingeniería de software se encuentra en [docs/README.md](docs/README.md):

- [Requerimientos (SRS)](docs/01-requerimientos.md)
- [Historias de Usuario](docs/02-historias-de-usuario.md)
- [Matriz de Trazabilidad](docs/03-matriz-trazabilidad.md)
- [Prototipo y Wireframes](docs/04-prototipo-wireframes.md)
- [SAD — Arquitectura de Software](docs/05-sad.md)
- [ADRs — Decisiones de Arquitectura](docs/adrs/README.md)
- [SDD — Documento de Diseño de Software](docs/sdd/SDD-crediflow.md)
- [Modelo de Datos](docs/06-modelo-datos.md)
- [Diseño de APIs REST](docs/07-diseno-apis.md)
- [Diseño UI/UX](docs/08-diseno-ui-ux.md)
