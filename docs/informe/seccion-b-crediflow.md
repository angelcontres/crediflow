### Sección B — Evidencia de Despliegue Propio en Máquina Ajena (CrediFlow)

> **Nota para el autor del repositorio (`crediflow`):** Las rutas de las imágenes utilizan el prefijo de marcador `<RUTA_A_CAPTURAS>/` (por ejemplo, `capturas-seccion-b/`). Reemplaza `<RUTA_A_CAPTURAS>` por la ruta relativa real donde alojes estas capturas dentro de tu repositorio.

* **Revisor asignado:** Carlos Fernando Patiño García
* **Repositorio verificado:** `https://github.com/angelcontres/crediflow`
* **Entorno del revisor (SO, usuario/hostname, motor de contenedores):** Ver captura `1-1-hostname.png` (Fedora / Linux con Podman emulando Docker CLI y `docker-compose`).

| N.° | Evidencia Requerida | Verificación / Detalle Técnico | Captura(s) de Respaldo |
| :---: | :--- | :--- | :--- |
| 1 | **Identificación del entorno ajeno y configuración de `.env`** | Comprobación de ejecución en máquina distinta a la del autor original (`hostname` y sesión de terminal del revisor) junto con la configuración de `APP_KEY` y credenciales en `.env` a partir de `.env.example`. | ![Entorno del revisor](<RUTA_A_CAPTURAS>/1-1-hostname.png)<br>![Configuración de APP_KEY en .env](<RUTA_A_CAPTURAS>/1-2-app-key.png) |
| 2 | **Despliegue limpio y construcción (`compose up --build`)** | Construcción multi-stage de la imagen y arranque limpio de los contenedores (`postgres`, `redis`, `app`, `worker`) con `docker compose up -d --build`. | ![Build de imagen](<RUTA_A_CAPTURAS>/2-1-compose-build.png)<br>![Recreación de contenedores](<RUTA_A_CAPTURAS>/2-2-compose-up.png)<br>![Arranque del stack](<RUTA_A_CAPTURAS>/2-3-compose-up.png) |
| 3 | **Estado saludable (`healthy`), flujo E2E y cola Redis** | Salida de `docker compose ps` con servicios activos y puerto `8000` expuesto; flujo E2E en API y UI (`POST` de solicitud, encolamiento en Redis con `EvaluateLoanRiskJob`) y verificación en `docker compose logs worker`. | ![Flujo E2E API](<RUTA_A_CAPTURAS>/3-1-api.png)<br>![Creación de solicitud en UI](<RUTA_A_CAPTURAS>/3-1-ui-post.png)<br>![Estado docker compose ps](<RUTA_A_CAPTURAS>/3-2-docker-ps.png)<br>![Estado en cola en UI](<RUTA_A_CAPTURAS>/3-3-ui-estado-en-cola.png)<br>![Logs del worker Redis](<RUTA_A_CAPTURAS>/3-4-logs-redis.png) |
| 4 | **Ejecución sin usuario `root`** | Verificación mediante `whoami` e `id` dentro de `app` y `worker` confirmando ejecución bajo usuario no privilegiado (`appuser`, UID/GID `1000`). | ![Usuario no privilegiado appuser](<RUTA_A_CAPTURAS>/4-1-non-root.png) |
| 5 | **Diagnóstico en vivo, migraciones y seeders** | Consumo estable de recursos (`docker compose stats --no-stream`) y verificación de migraciones y datos iniciales (seeders) aplicados correctamente en PostgreSQL. | ![Estadísticas de contenedores](<RUTA_A_CAPTURAS>/5-1-stats.png)<br>![Migraciones aplicadas](<RUTA_A_CAPTURAS>/5-2-migraciones.png)<br>![Seeders cargados](<RUTA_A_CAPTURAS>/5-3-seeds.png) |
