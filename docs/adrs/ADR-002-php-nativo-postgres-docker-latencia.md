# ADR-002: Ejecución Nativa de PHP 8.4 en Windows + PostgreSQL 16 en Docker

- **Estado:** Aceptado
- **Fecha:** 2026-12-04

## Contexto
El caso práctico requiere PostgreSQL en Docker y enfatiza evitar problemas de latencia al levantar el sistema en Windows.

## Opciones Consideradas
1. **Todo en Docker (PHP-FPM + Nginx + PostgreSQL) con bind mount de `vendor/`:** en Windows + Docker Desktop, montar miles de archivos PHP de Laravel genera latencia severa en cada carga de autoload/clases.
2. **PHP 8.4 nativo en Windows + solo PostgreSQL 16 en Docker (Elegida):** el código y `vendor/` viven en el sistema de archivos NTFS nativo de Windows mientras la base de datos corre aislada en Docker (`postgres:16-alpine`).

## Decisión
- Ejecutar `php artisan serve` y `php artisan queue:work` directamente con PHP 8.4 nativo (que ya cuenta con `pdo_pgsql` y `pgsql`).
- Ejecutar PostgreSQL 16 en [docker-compose.yml](../../docker-compose.yml) exponiendo el puerto **`5434:5432`** (evitando los puertos `5432` y `5433` ya ocupados por otros contenedores en el host).
- Usar Tailwind CSS vía CDN en [layouts/app.blade.php](../../resources/views/layouts/app.blade.php) para no depender de un proceso Vite/Node al levantar.

## Consecuencias
- **Positivas:** arranque inmediato (<2s), respuestas HTTP medidas en `51–178 ms` contra PostgreSQL 16 real, y cero fricción con otros contenedores Docker existentes.
- **Negativas / Mitigación:** si se moviera a producción Linux con builds estáticos, bastaría sustituir el CDN por `npm run build` sin cambiar las vistas Blade.
