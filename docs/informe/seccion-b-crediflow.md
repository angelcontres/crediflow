### Sección B — Evidencia de Despliegue Propio en Máquina Ajena (CrediFlow)

> **Nota para el autor del repositorio (`crediflow`):** Las rutas de las imágenes utilizan el prefijo de marcador `<RUTA_A_CAPTURAS>/` (por ejemplo, `capturas-seccion-b/`). Reemplazá `<RUTA_A_CAPTURAS>` por la ruta relativa real donde alojes estas capturas dentro de tu repositorio.

* **Revisor asignado:** Carlos Fernando Patiño García
* **Repositorio verificado:** `https://github.com/angelcontres/crediflow`
* **Entorno del revisor (SO, usuario/hostname, motor de contenedores):** Ver captura `1-hostname.png` (Fedora / Linux con Podman emulando Docker CLI y `docker-compose`).

| N.° | Evidencia Requerida | Verificación / Detalle Técnico | Captura(s) de Respaldo |
| :---: | :--- | :--- | :--- |
| 1 | **Identificación del entorno ajeno (hostname / usuario)** | Comprobación de ejecución en máquina distinta a la del autor original (`hostname` y sesión de terminal del revisor). | ![Entorno del revisor](<RUTA_A_CAPTURAS>/1-hostname.png) |
| 2 | **Despliegue limpio y construcción (`compose up --build`)** | Clonación del repositorio, configuración de `.env` a partir de `.env.example` (con `APP_KEY` y credenciales) y arranque limpio con `docker compose up -d --build` (migraciones y seeders ejecutados automáticamente por `docker/entrypoint.sh`). | ![Build de imagen](<RUTA_A_CAPTURAS>/2-1-compose-build.png)<br>![Recreación de contenedores](<RUTA_A_CAPTURAS>/2-2-compose-up.png)<br>![Arranque y migraciones](<RUTA_A_CAPTURAS>/2-3-compose-up.png) |
| 3 | **Estado saludable (`healthy`) y exposición de puertos** | Salida de `docker compose ps` confirmando `postgres`, `redis`, `app` y `worker` activos, con solo el puerto `8000` expuesto al host y `5432`/`6379` internos en `crediflow_net`. | ![Estado docker ps](<RUTA_A_CAPTURAS>/3-2-docker-ps.png) |
| 4 | **Flujo E2E (UI/API) y procesamiento en cola (`worker`)** | Creación de solicitud desde UI/API, encolamiento asíncrono en Redis (`EvaluateLoanRiskJob`), transición de estado y verificación en vivo mediante `docker compose logs worker`. | ![Flujo E2E API](<RUTA_A_CAPTURAS>/3-1-api.png)<br>![Creación de solicitud en UI](<RUTA_A_CAPTURAS>/3-1-ui-post.png)<br>![Estado en cola en UI](<RUTA_A_CAPTURAS>/3-3-ui-estado-en-cola.png)<br>![Logs del worker Redis](<RUTA_A_CAPTURAS>/3-4-logs-redis.png) |
