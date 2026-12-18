# url-routing

Routing de URLs para los sitios de **genealogía** y **POS** (Contrastocolor), que son la misma aplicación PHP: el `Host` de cada petición decide cuál se sirve. El tipo de recurso se infiere de la **forma** del primer segmento de la URL (cantidad de dígitos, letras), no de palabras.

Este archivo solo orienta. La documentación vive en [`docs/`](docs/); el esquema de URLs, que es lo que más se consulta, está en [`docs/README_URLS.md`](docs/README_URLS.md). Para empezar rápido: [`00-LEEME.md`](00-LEEME.md); para otra IA: [`00-CONTEXTO_IA.md`](00-CONTEXTO_IA.md); lo que falta: [`02-PENDIENTES.md`](02-PENDIENTES.md).

## Qué carpeta se publica

**Solo `public/`.** El servidor web apunta ahí (`root /var/www/php/url-routing/public`, ver `deploy/nginx.conf.example`); el resto del proyecto, incluido este archivo, no se sirve. No pongas nada en `public/` que no deba ser público.

## Requisitos

PHP 8.1 o más, con `pdo`, `pdo_pgsql` (y `pdo_sqlite` si algún sitio usa SQLite), `mbstring` y `ctype`. Composer, solo para instalar las dependencias.

## Probarlo en local

Sin configurar nada, cada sitio usa un SQLite local en `var/`. Para PostgreSQL y el criterio de qué motor usar en cada sitio, ver [`docs/DATABASE.md`](docs/DATABASE.md).

```bash
composer install
php bin/migrate.php genealogy --seed     # crea var/genealogy.sqlite con datos de demo
php bin/migrate.php pos --seed           # crea var/pos.sqlite con datos de demo
php -S spa.tudominio.local:8000 -t public public/index.php
php -S spa.contrastocolor.local:8001 -t public public/index.php
```

Los hosts van a `/etc/hosts` apuntando a `127.0.0.1` (`spa.tudominio.local`, `eng.tudominio.local`, `spa.contrastocolor.local`, `eng.contrastocolor.local`). Para ponerlo en un servidor, ver [`docs/DESPLIEGUE.md`](docs/DESPLIEGUE.md).

## Pruebas

```bash
composer install
./vendor/bin/phpunit
phpstan analyse --no-progress    # la CI lo corre en el job `analisis-estatico`
```

La suite corre siempre contra SQLite en memoria y, si defines `TEST_PG_DSN`, de nuevo contra PostgreSQL (así lo hace la CI). Detalle en [`docs/DATABASE.md`](docs/DATABASE.md). PHPStan va a nivel 7 sobre PHP 8.1, el piso de `composer.json` (`phpstan.neon.dist`): pide que cada array diga de qué es en el docblock (`@param array<string, mixed> $params`, `@return list<string>`). Si no lo tienes, `composer global require phpstan/phpstan:^2.1`.

## Cómo está ordenado el código

| Carpeta | Qué hay |
|---|---|
| `src/Controllers/`, `src/Repositories/`, `src/Routing/` | Una petición: el controlador la atiende, el repositorio habla con la base y `src/Routing/` decide qué controlador. |
| `src/Support/Nucleo/` | Lo que todo usa: `Config`, `Container`, `ServiceLocator`, `Logger`, `Textos` y `Vista`. |
| `src/Support/Datos/` | La base: `Database`, `Migrator` y `QueryCache`. |
| `src/Support/Seguridad/` | Quién puede qué: `AccessPolicy`, `RateLimiter`, `SessionManager`, `RequestValidator` y las cabeceras de seguridad. |
| `src/Support/Web/` | Lo que toca la respuesta HTTP: páginas de error, `Flash`, `HostParser`, `UrlHelper` y las respuestas condicionales. |
| `src/Support/Rutas/` | `Router`, la tabla de rutas y el registro de URLs que dieron 404 o 301. |
| `src/Support/Dominio/` | Reglas del sitio: carrito, etiquetas, formatos, exportación GEDCOM, dígito verificador y retiros. |
| `src/Support/Operacion/` | Lo que usa quien administra: copias, `HealthCheck`, APM, `Benchmark` y `AssetOptimizer`. |
| `src/Support/Privacidad.php` | Se queda en la raíz de `src/Support/`: `tests/App/Support/PrivacidadSinAtajosTest.php` lo nombra por ruta. |
| `src/Ayudas/` | Las funciones sueltas que `public/index.php` carga para las vistas (`enlace()`, `esc()`, `t()`…) y el contador de URLs: archivos con funciones, no clases. |
| `src/Cli/` | Lo que hacen los comandos de `bin/` cuando son largos: `bin/persona.php` lee la línea y cada orden vive en `src/Cli/Persona/`. |
| `config/`, `resources/`, `database/` | Datos estáticos: rutas, vistas y textos por idioma (`resources/views/`, `resources/lang/`) y migraciones. |
| `var/` | Datos dinámicos (bases SQLite, estado, registros). No se versiona. |
| `deploy/`, `docs/` | Artefactos: configuración de nginx, prueba de humo, `desplegar-vps.sh` (simula por omisión) y documentación. |

Cada clase vive en el namespace de su carpeta (`App\Support\Datos\Database`).

## Scripts de `bin/`

| Script | Para qué |
|---|---|
| `php bin/migrate.php <sitio> [--seed]` | Aplica las migraciones de un sitio (`genealogy` o `pos`); `--seed` carga datos de demostración (solo desarrollo). |
| `php bin/rutas.php > docs/RUTAS.md` | Regenera la lista de rutas desde `config/routes/`. No edites `RUTAS.md` a mano. |
| `php bin/fusionar.php [grupo] <duplicado> <vigente> [--confirmar]` | Fusiona una persona (o, con `grupo`, un apellido) duplicada en la que queda y deja su id como alias con un 301; sin `--confirmar` solo muestra qué movería. |
| `php bin/persona.php acceso <id>` · `resumen <id>` · `suprimir <id> [--pedido=N] [--confirmar]` · `rectificar <id> <tabla.columna>=<valor> [--suceso=N] [--pedido=N] [--confirmar]` · `rectificacion <id> <tabla.columna> [--pedido=N]` · `entrega <id> [--dias=N \| --revocar]` · `reaplicar [--confirmar]` | Responde a quien pide ver, corregir o borrar sus datos: imprime lo que hay de una persona, un borrador de lo que decirle (solo cuentas: ninguna fecha ni nombre), la suprime (sin `--confirmar` solo muestra qué quitaría), corrige un campo de la ficha diciendo si cambia lo que ve un visitante (sin `--confirmar` solo lo simula), anota qué campo se corrigió a mano (sin los valores), crea un enlace y una clave para que la persona lea todo lo que hay de ella (lo oculto incluido; solo tras comprobar quién pide) o vuelve a quitar a quien volvió con una copia de seguridad. Ver `docs/ACCESO.md`. |
| `php bin/urls-informe.php [--dias=7] [--maximo=20]` | Resume qué formas de URL dieron 404 o 301 (nunca la URL: ver `docs/URL_STRUCTURES.md`), para encontrar enlaces rotos y saber cuándo quitar una redirección vieja. |
| `php bin/orden.php <id> <estado> [--detalle="Texto"] [--guia=NUMERO]` | Avanza el estado de una orden del sitio POS (`pendiente`, `pagada`, `enviada`, `entregada`, `cancelada`, `devuelta`) y lo anota en su historial; `--guia` guarda el número de seguimiento. No devuelve el stock de una cancelada. |
| `php bin/id.php completar <número> [<ancho>]` · `verificar <id>` | Completa un id con su dígito de verificación o comprueba que lo tiene bien (ver `IDS_DIGITO_VERIFICADOR`). |
| `php bin/copias.php --destino=CARPETA [--sitios=…] [--dias=30] [--enviar='CMD {archivo}'] [--cifrar-para=age1…]` | La copia diaria de las bases (`pg_dump` o `VACUUM INTO`), comprobada antes de tomar su nombre, con permiso 600; borra las de más de `--dias` días, puede cifrarlas con age para que el servidor no pueda descifrarlas (`--cifrar-para`) y sacarlas del servidor con `--enviar`. Pensado para cron (no imprime nada si todo salió bien). Ver `docs/DESPLIEGUE.md`, sección 11. Con `--vigilar` avisa si falta una copia reciente (otro cron, mejor en la máquina que las recibe) y con `--verificar` restaura una de verdad y cuenta las filas de cada tabla. |
| `php bin/solicitudes.php [--ver=N \| --atender=N \| --rechazar=N \| --depurar \| --solo-nuevas]` | Las solicitudes de ver, corregir o borrar los datos de una persona que llegan por `/s/{id}/`: lista las que esperan (sin quién pidió ni qué escribió: pensado para cron), avisa solo de las que llegaron desde la última vez (`--solo-nuevas`), muestra una en tu terminal, la cierra o borra el correo y el texto de las viejas (y las entregas con clave vencidas hace mucho). Ver `docs/DESPLIEGUE.md`, sección 8. |
| `php bin/pedidos-retiro.php [--ocultar [--solo-ocultados]] [--horas=N] \| --solo-nuevos \| --depurar [--meses=N]` | Lista los pedidos de retiro que esperan al propietario; pensado para cron (no imprime nada si no hay). Con `--ocultar` oculta los que pasaron del plazo; con `--solo-ocultados`, solo imprime en la corrida que ocultó algo. `--solo-nuevos` avisa solo de los que llegaron desde la última corrida (y va solo); `--depurar` borra el correo y el texto de los resueltos hace más de `--meses` (12 por omisión). |

La base de datos sale de `DB_DSN_<SITIO>` (o de `.env`), igual que en la aplicación web; sin ella, un SQLite local en `var/`. No existe un `DB_DSN` compartido a propósito: los dos sitios tienen tablas con los mismos nombres (ver [`docs/DATABASE.md`](docs/DATABASE.md)).

## Documentación

| Documento | Contenido |
|---|---|
| [`docs/README_URLS.md`](docs/README_URLS.md) | Los principios del esquema de URLs, cómo agregar un tipo de recurso, seguridad y convenciones |
| [`docs/URL_STRUCTURES.md`](docs/URL_STRUCTURES.md) | La gramática de formatos, con ejemplos |
| [`docs/RUTAS.md`](docs/RUTAS.md) | Todas las rutas (generado) |
| [`docs/ACCESO.md`](docs/ACCESO.md) | Qué es privado y quién puede verlo (`OWNER_TOKEN`; no hay cuentas de usuario) |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Una base de datos por sitio, SQLite o PostgreSQL |
| [`docs/DESPLIEGUE.md`](docs/DESPLIEGUE.md) | Cómo ponerlo en un servidor y comprobar que quedó bien |
| [`docs/MANTENIMIENTO.md`](docs/MANTENIMIENTO.md) | Qué comando de `bin/` usar y en qué orden: cron, duplicados, pedidos de datos, despliegues |
| [`docs/SOLICITUDES.md`](docs/SOLICITUDES.md) | El recorrido completo cuando alguien pide ver, corregir o borrar sus datos: comprobar quién pide, el acceso, la entrega con clave, rectificar, suprimir y qué responder |
| [`docs/ENSAYO-SOLICITUDES.md`](docs/ENSAYO-SOLICITUDES.md) | Guía para ensayar ese recorrido una vez con datos reales (y una copia restaurada) antes de abrir al público |
