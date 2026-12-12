# Contexto para otra IA: `url-routing/`

Hechos del repositorio `lol-protocol/php`, carpeta `url-routing/`. Lo que no esté aquí o en `docs/`, no lo supongas: pregunta.

## Qué es
Una sola aplicación PHP que sirve **dos sitios**: genealogía y POS (Contrastocolor). El `Host` de la petición decide cuál; el subdominio de tres letras (`spa.`, `eng.`) decide el idioma. El tipo de recurso se infiere de la **forma** del primer segmento de la URL (largo y dígito verificador), no de palabras.

## Stack
- PHP >= 8.1 (CI en 8.1 a 8.4), sin framework. Extensiones: `pdo`, `pdo_pgsql` (y `pdo_sqlite` si un sitio usa SQLite), `mbstring`, `ctype`.
- Cada sitio elige su base: SQLite local en `var/` por omisión, o PostgreSQL (`DB_DSN_GENEALOGY`, `DB_DSN_POS`).
- Pruebas: PHPUnit 10 (SQLite siempre; PostgreSQL si `TEST_PG_DSN`). Estático: PHPStan 2.1, **nivel 7**. Navegador: Playwright + axe-core (`tests/navegador/`).
- Producción documentada: nginx + PHP-FPM en Ubuntu 24.04 (`deploy/nginx.conf.example`).

## Arquitectura (una petición)
1. `public/index.php` carga la configuración (`src/Support/Nucleo/Config.php`, `.env`, zona horaria fija) y elige el sitio con `src/Support/Web/HostParser.php`.
2. `src/Routing/` y `src/Support/Rutas/Router.php` resuelven la URL con las rutas de `config/routes/*.php`.
3. Un controlador de `src/Controllers/{Genealogy,POS}/` pide datos a `src/Repositories/` (SQL portátil entre SQLite y PostgreSQL, vía `src/Support/Datos/Database.php`).
4. La vista de `resources/views/` se dibuja dentro de `resources/views/_layout.php`; los textos del marco salen de `src/Support/Nucleo/Textos.php` (`resources/lang/spa.php` y `eng.php`, función `t()`).
5. `src/Support/Web/ErrorPage.php` dibuja los errores con el diseño del sitio.

`src/Support/` se ordena por tema: `Nucleo`, `Datos`, `Seguridad`, `Web`, `Rutas`, `Dominio`, `Operacion`. Otras carpetas: `database/{genealogy,pos}/migrations`, `bin/` (comandos), `deploy/`, `docs/`, `tests/`.

## Decisiones que no se cambian sin preguntar
- **Una página oculta responde byte a byte igual que una inexistente** (`ResponseHeadersTest` lo comprueba, también con hosts `eng.`).
- **El propietario entra con un token** (`OWNER_TOKEN`), no con login. Sus páginas viven bajo `/0/`.
- **Pedidos de retiro** (`/r/{id}/`) y **solicitudes de datos** (`/s/{id}/`): el cron avisa y puede ocultar páginas vencidas; nunca decide por el propietario. Los correos de cron no llevan quién pidió ni qué escribió.
- **Idiomas:** solo lo traducido anuncia `hreflang` y declara su idioma en `<html lang>`; una página en español bajo `eng.` declara `es` y su canónica es la del idioma base.
- **No se borra código sin uso:** se marca `@deprecated` (hoy `QueryCache`, `SessionManager` y `AssetOptimizer`).
- El inglés de `resources/lang/eng.php` lo escribió una IA y **no tiene revisión nativa**.
- Reglas del repositorio en `/CLAUDE.md`: un PR por carpeta, en borrador, la persona fusiona; documentos en español.

## Dependencia hermana
`src/Support/Dominio/FiltroPedidos.php` carga `../defamatory-content-review/` con su `Loader` si está al lado (o `FILTRO_DIFAMACION_DIR`); si no, el sitio sigue sin ella.

## Comandos (desde `url-routing/`)
```bash
composer install
./vendor/bin/phpunit                          # TEST_PG_DSN=... para PostgreSQL
phpstan analyse --no-progress                 # nivel 7
php bin/migrate.php genealogy --seed          # y: pos
php -S spa.tudominio.local:8000 -t public public/index.php
cd tests/navegador && npm ci && npm test      # accesibilidad
./deploy/smoke-test.sh                        # despliegue de verdad (nginx + PHP-FPM)
./deploy/desplegar-vps.sh [--aplicar]         # en el VPS; sin argumento solo simula
```
Comandos de `bin/`: `migrate`, `pedidos-retiro`, `solicitudes`, `persona`, `copias`, `fusionar`, `id`, `orden`, `rutas`, `urls-informe` (cada uno explica su uso en su cabecera).

## Dónde leer más
`README.md` (tabla de carpetas), `docs/DESPLIEGUE.md` (guía paso a paso), `docs/MANTENIMIENTO.md` (qué comando y cuándo), `docs/ACCESO.md`, `docs/README_URLS.md`, `docs/DATABASE.md`.
