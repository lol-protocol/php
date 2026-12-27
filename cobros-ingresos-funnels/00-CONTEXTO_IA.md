# Contexto para otra IA · cobros-ingresos-funnels

Proyecto dentro del monorepo `lol-protocol/php` (leé `../CLAUDE.md` antes de tocar nada). Documentación en español.

## Stack
- PHP **≥ 8.3** (piso fijado a propósito), PostgreSQL, PDO con `pdo_pgsql`. Sin framework y sin paquetes en producción.
- Desarrollo: PHPUnit 11.5.56 y PHPStan 2.4.0 (nivel 8), fijados en `composer.lock`.
- Servidor: PHP-FPM + nginx (o Caddy/Apache). Sin login a propósito (el código viejo vive en `_Garbage/`).

## Arquitectura
- `public/index.php`: front controller; `src/Http/Router.php` despacha `?page=...` a `src/Controllers/`.
- `src/Exportaciones/`: el formato de cada CSV (nombre, encabezados y filas); el controlador solo lee los filtros.
- `src/Operaciones/`: lo que un controlador hace bajo candado y en transacción (alta, edición y anulación de boletas y pagos,
	alta de cliente, corrección de rango y devolución de notas).
- `src/` por tema: `Nucleo/` (Config, Database, Migrador, errores), `Http/` (Router, Peticion, Csrf, EnvioUnico, Descarga, CSV),
	`Vista/` (View, `funciones_de_vista.php` y `funciones/`, etiquetas, paginación), `Dominio/` (Dinero, reglas de boleta, pago y cliente,
	mayoría de edad y las validaciones: `Validacion`, `ValidacionDeMontos`, `ValidacionDeTextos` y `ValidacionDeFechas`) y `Consulta/` (filtros y períodos). `Respaldo/`, `Tasas/`, `Estado/` y `Acceso/` son de un solo tema;
	`Desarrollo/` es solo para `bin/recrear_con_datos_de_ejemplo.php`. Los namespaces siguen las carpetas (`App\Nucleo\Config`).
- `datos/estaticos/` (migraciones y `datos-de-ejemplo.php`) va con el código; `datos/dinamicos/` (respaldos) lo genera la app y git lo ignora.
- `docs/`: el porqué largo de las reglas (dinero, cartera, listado de boletas, historial de tasas, reglas de pago y de cliente,
	conexión a la base). El código lleva una línea por método y apunta al documento: leelo antes de cambiar esas reglas.
- `src/Repositories/`: acceso a datos, una carpeta por entidad (`Boletas/`, `Pagos/`, `Clientes/`, `Cartera/`…; el árbol está en el
	README). Leen con el trait `Consultas` (`filas()`, `fila()`, `valor()`, `ejecutar()`). SQL con parámetros; lo que se
	interpola sale de constantes del código.
- `views/`: plantillas PHP; toda salida pasa por `e()` (lo exige una prueba).
- `datos/estaticos/migraciones/NNN_*.sql`: cambios numerados (hoy hasta la 024); `src/Nucleo/Migrador.php` los aplica en una
	transacción cada una. Antes de crear una, mirá el último número en `master` y en los PR abiertos.
- `bin/`: comandos (`migrar`, `actualizar_tasas`, `respaldar`, `estado`, `comprobar_acceso`, `anonimizar`,
	`purgar_anonimizados`, `pagos_futuros`, `recrear_con_datos_de_ejemplo`). `deploy/cobros.cron` trae los crons.

## Decisiones que no se cambian sin preguntar
- Montos `NUMERIC(15, 3)` (migración 019); las reglas comparan en milésimas con `Dinero::milesimas()`.
	`Dinero::centavos()` está `@deprecated`. Cada moneda tiene sus decimales (0, 2 o 3, de ISO 4217).
- Un centavo o menos de saldo cuenta como cero (`Dinero::UN_CENTAVO`, también en SQL), así que una boleta tiene que ser
	mayor que 0,01.
- Catálogo de países y monedas cotejado con ISO el 15-nov-2026 (ver README). Las tasas de ejemplo son falsas.
- No se guarda la fecha de nacimiento (migración 021): solo el rango de edad. Anonimizar un cliente se puede
	deshacer durante 7 días.
- `composer audit` **no** está en la CI a propósito. No se borra código sin uso: se marca `@deprecated`.

## Configuración (variables de entorno)
- Obligatorias fuera de desarrollo: `DB_NAME`, `DB_USER`, `DB_PASSWORD`. También `DATABASE_URL`, `DB_HOST`, `DB_PORT`, `DB_SSLMODE`.
- `APP_TIMEZONE` (zona del negocio), `RESPALDOS_CARPETA`, `TASAS_FUENTE`/`TASAS_URL`. **No** definir `APP_ENV` en
	producción; con `APP_ENV=dev` valen los datos por defecto de desarrollo.

## Comandos
- Pruebas: `service postgresql start`, `export APP_ENV=dev`, `composer install`,
	`php bin/recrear_con_datos_de_ejemplo.php` (borra y rearma la base), `./vendor/bin/phpunit`, `./vendor/bin/phpstan analyse`.
- Atajos de `composer`: `test`, `analyse`, `migrar`, `tasas`, `acceso`, `respaldar`, `estado`, `auditar`.
- Rol y base de desarrollo: `cobros_app` / `cobros_ingresos_funnels` (receta en el README, «Instalación»).

## Trampas conocidas
- Ubuntu 24.04 con PHP 8.3 es el entorno de siempre; PHP 8.4 y 8.5 también pasan las pruebas y la CI las corre. Ubuntu 26.04 (PHP 8.5, PostgreSQL 18) también se probó, sin `vps-setup/`, que no corre ahí. `$http_response_header` está deprecada en 8.5: se usa `fopen` + `stream_get_meta_data()`.
- `README.md` debe nombrar cada archivo de `src/Nucleo/`, `Http/`, `Vista/`, `Dominio/` y `Consulta/`, cada carpeta de
	`src/`, cada comando de `bin/` y cada migración: lo comprueba
	`tests/Unit/ReadmeNombraLoQueHayTest.php`.
- Un PR por carpeta de proyecto, en borrador; el autor lo fusiona cuando está en verde (ver `../CLAUDE.md`).
