# 🧾 Cambios del pulido

Registro de lo aplicado en este pulido de `url-routing/`, con el PR de cada cosa.

| Ítem | Qué se hizo | Dónde |
|---|---|---|
| C1 | `Rectificacion/Cambios.php` importa `SupresionRepository` (sin eso fallaban 12 pruebas y PHPStan) | #956 |
| C2 | `master` roto por `#908` + `#910`: ya corregido | #925 (fusionado) |
| C3 | `Barrido::barrer()` llama a `clearstatcache()`: la prueba del barrido fallaba si se corría sola | #960 |
| C4 | CI de `master`: comprobado, los runs de `url-routing` salieron en verde | sin cambio |
| C5 | #942 (otra sesión) choca con #940 | sin cambio: lo decide quien lo hizo o la persona |
| C6 | Archivos nuevos con más de 100 líneas | sin cambio: es estilo; queda en `02-PENDIENTES.md` |
| D1 | `00-LEEME.md` | este PR |
| D2 | `00-CONTEXTO_IA.md` | este PR |
| D3 | `deploy/desplegar-vps.sh` ya existe: sin argumentos solo simula, con `--aplicar` ejecuta, respalda antes y no usa `rsync` | sin cambio |
| D4 | `02-PENDIENTES.md` | este PR |

La carpeta de despliegue de este proyecto se llama `deploy/`, no `despliegue/`: se respetó el nombre que ya tenía.

## 🧭 Índice por tema

Este registro tiene 61 secciones con cambios, en el orden en que se escribieron: varias sesiones a la vez, así que las «rondas» no van en fila (una letra, como 11b, marca la repetida).

**Revisiones y errores corregidos** (11): [Revisión del módulo de exclusiones (panel `/x/` y formulario `/q/{id}/`)](#-revisión-del-módulo-de-exclusiones-panel-x-y-formulario-qid) · [Un salto de línea final ya no pasa por válido](#-un-salto-de-línea-final-ya-no-pasa-por-válido) · [PHPStan nivel 8 (#1252)](#-phpstan-nivel-8-1252) · [Dos errores de UTF-8 y menos `$_SERVER` repetido (#1381)](#-dos-errores-de-utf-8-y-menos-_server-repetido-1381) · [El log conserva el contexto y `Tiempo::HORA` y `Tiempo::DIA` (#1387)](#-el-log-conserva-el-contexto-y-tiempohora-y-tiempodia-1387) · [Revisión: respaldo de las bases y usuario del despliegue](#-revisión-respaldo-de-las-bases-y-usuario-del-despliegue) · [Revisión de errores, módulos y repeticiones (ronda 20)](#-revisión-de-errores-módulos-y-repeticiones-ronda-20) · [Revisión del 26-dic-2026](#-revisión-del-26-dic-2026) · [Apache, proxy inverso y copias del despliegue (ronda 28)](#-apache-proxy-inverso-y-copias-del-despliegue-ronda-28) · [Operaciones a la vez en SQLite y copias fuera del servidor (ronda 29)](#-operaciones-a-la-vez-en-sqlite-y-copias-fuera-del-servidor-ronda-29) · [Turno para numerar en PostgreSQL y guía de instalación (ronda 30)](#-turno-para-numerar-en-postgresql-y-guía-de-instalación-ronda-30)

**Archivos, clases y pruebas más cortos** (19): [Ordenar public/index.php y bin/persona.php (ronda 4)](#-ordenar-publicindexphp-y-binpersonaphp-ronda-4) · [Partir PagesTest (ronda 5)](#-partir-pagestest-ronda-5) · [Partir cuatro pruebas más (ronda 6)](#-partir-cuatro-pruebas-más-ronda-6) · [bin/persona.php como los otros tres scripts (ronda 7)](#-binpersonaphp-como-los-otros-tres-scripts-ronda-7) · [Ayudantes y módulos del código de exclusiones (ronda 8)](#-ayudantes-y-módulos-del-código-de-exclusiones-ronda-8) · [Las pruebas de extremo a extremo comparten `ConPeticiones` (ronda 9)](#-las-pruebas-de-extremo-a-extremo-comparten-conpeticiones-ronda-9) · [Las pruebas largas de las exclusiones, por tema (ronda 10)](#-las-pruebas-largas-de-las-exclusiones-por-tema-ronda-10) · [Helpers, menos repetición y archivos más cortos (ronda 11)](#-helpers-menos-repetición-y-archivos-más-cortos-ronda-11) · [Las pruebas más largas, por tema (ronda 11b)](#-las-pruebas-más-largas-por-tema-ronda-11b) · [Las pruebas más largas, por tema (ronda 12)](#-las-pruebas-más-largas-por-tema-ronda-12) · [Las pruebas más largas, por tema (ronda 13)](#-las-pruebas-más-largas-por-tema-ronda-13) · [Las pruebas más largas, por tema (ronda 14)](#-las-pruebas-más-largas-por-tema-ronda-14) · [Las pruebas más largas, por tema (ronda 15)](#-las-pruebas-más-largas-por-tema-ronda-15) · [Las pruebas más largas, por tema (ronda 16)](#-las-pruebas-más-largas-por-tema-ronda-16) · [Cuatro archivos de `src/` bajan de 100 líneas](#-cuatro-archivos-de-src-bajan-de-100-líneas) · [Consola, aciertos de rutas y el marco de las páginas en partes (ronda 17)](#-consola-aciertos-de-rutas-y-el-marco-de-las-páginas-en-partes-ronda-17) · [`AccessPolicy` y `Router` bajan de 100 líneas](#-accesspolicy-y-router-bajan-de-100-líneas) · [Cinco archivos más de `src/` bajan de 100 líneas](#-cinco-archivos-más-de-src-bajan-de-100-líneas) · [Los últimos ocho archivos de `src/` bajan de 100 líneas](#-los-últimos-ocho-archivos-de-src-bajan-de-100-líneas)

**Menos código repetido** (7): [Menos código repetido: vistas, formularios públicos y avisos](#-menos-código-repetido-vistas-formularios-públicos-y-avisos) · [Segunda pasada de código repetido: tablas, búsquedas y formularios](#-segunda-pasada-de-código-repetido-tablas-búsquedas-y-formularios) · [Menos código repetido: copias y depuración (#1491)](#-menos-código-repetido-copias-y-depuración-1491) · [Menos código repetido en las pruebas](#-menos-código-repetido-en-las-pruebas) · [Tercera pasada de código repetido: guardianes, topes y carrito](#-tercera-pasada-de-código-repetido-guardianes-topes-y-carrito) · [Tercera pasada de código repetido: fusiones, formularios y rutas (#1567)](#-tercera-pasada-de-código-repetido-fusiones-formularios-y-rutas-1567) · [Lo que las pruebas repetían](#-lo-que-las-pruebas-repetían)

**Nombres en español** (6): [Nombres en español en `Support/Web/` (ronda 16b)](#-nombres-en-español-en-supportweb-ronda-16b) · [Nombres en español en `Support/Seguridad/` (ronda 21b)](#-nombres-en-español-en-supportseguridad-ronda-21b) · [Nombres en español en `Support/Nucleo/` (ronda 22)](#-nombres-en-español-en-supportnucleo-ronda-22) · [Nombres en español en `Support/Datos/` (ronda 23)](#-nombres-en-español-en-supportdatos-ronda-23) · [Nombres en español en `Support/Rutas/Router.php` (ronda 24)](#-nombres-en-español-en-supportrutasrouterphp-ronda-24) · [Nombres en español en `Controllers/Concerns/` (ronda 25)](#-nombres-en-español-en-controllersconcerns-ronda-25)

**A `_Garbage/`** (4): [Lo prescindible pasa a `_Garbage/`](#-lo-prescindible-pasa-a-_garbage) · [`QueryCache` y APM a `_Garbage/` (ronda 17b)](#-querycache-y-apm-a-_garbage-ronda-17b) · [Checkout sin bloque repetido y `Carpetas::publica()` a `_Garbage/` (ronda 18)](#-checkout-sin-bloque-repetido-y-carpetaspublica-a-_garbage-ronda-18) · [Ocho métodos sin uso en producción a `_Garbage/` (ronda 19)](#-ocho-métodos-sin-uso-en-producción-a-_garbage-ronda-19)

**Privacidad, exclusiones y árboles** (14): [El formulario de exclusión se enlaza desde el pie de cada persona](#-el-formulario-de-exclusión-se-enlaza-desde-el-pie-de-cada-persona) · [La búsqueda encuentra más apellidos europeos sin escribir sus marcas](#-la-búsqueda-encuentra-más-apellidos-europeos-sin-escribir-sus-marcas) · [Cada variante dice su color y su talla](#-cada-variante-dice-su-color-y-su-talla) · [Correo para responder a una solicitud de exclusión](#-correo-para-responder-a-una-solicitud-de-exclusión) · [Bloqueo temporal de una solicitud de exclusión](#-bloqueo-temporal-de-una-solicitud-de-exclusión) · [Quien murió hace menos de 50 años no se muestra](#-quien-murió-hace-menos-de-50-años-no-se-muestra) · [Fusiones, exclusiones y plazos (ronda 21)](#-fusiones-exclusiones-y-plazos-ronda-21) · [Un visitante ve menos: solo el año, y a nadie sin fechas](#-un-visitante-ve-menos-solo-el-año-y-a-nadie-sin-fechas) · [Los textos que nadie ha revisado no se muestran](#-los-textos-que-nadie-ha-revisado-no-se-muestran) · [Las fichas no salen en los buscadores](#-las-fichas-no-salen-en-los-buscadores) · [Los árboles nuevos nacen privados](#-los-árboles-nuevos-nacen-privados) · [Quien no está en ningún árbol tampoco se muestra](#-quien-no-está-en-ningún-árbol-tampoco-se-muestra) · [Poner personas en un árbol, o quitarlas, desde el sitio](#-poner-personas-en-un-árbol-o-quitarlas-desde-el-sitio) · [Cambiar el nombre y la descripción de un árbol](#-cambiar-el-nombre-y-la-descripción-de-un-árbol)

## Opcionales
- ✅ **D1** · `00-LEEME.md` · resumen corto con emojis y los pasos en el VPS. **Los pasos de Windows quedaron como FALTANTE**: no consta cómo se copian los cambios desde Windows.
- ✅ **D2** · `00-CONTEXTO_IA.md` · stack, arquitectura de una petición, decisiones que no se cambian, dependencia hermana y comandos, con las rutas actuales (`src/`, `resources/`).
- ✅ **D3** · `deploy/desplegar-vps.sh` · simula por omisión; `--aplicar` respalda (permisos 600, sin `vendor/`), hace `git pull --ff-only`, instala, migra y recarga el servicio `php*-fpm` que encuentre. No copia archivos ni usa `rsync`.
- ✅ **D4** · `02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ `README.md` y `docs/DESPLIEGUE.md` (paso 9) · mencionan los archivos y el script nuevos.

## Lo que no se hizo
- ⚠️ **Secretos reales:** no había ninguno. `.env` no está versionado y `.env.example` trae las claves vacías, así que no hizo falta un `.env.ejemplo` nuevo.
- ⚠️ **No se renombró nada** ni se tocó código de la aplicación: solo ejemplo de nginx, documentación y un script nuevo.
- 🧪 **No se pudo probar** `desplegar-vps.sh --aplicar` en un VPS real ni en Ubuntu 26.04; se probó en un clon local con `composer` y `systemctl` falsos.

# Segundo pulido de `url-routing/`

Diagnóstico solo de lectura (código compilado, servidor y scripts probados de verdad), y después se aplicó lo aprobado.

## Correcciones
- ✅ **C1** · `.github/workflows/pruebas-url-routing.yml` · la matriz suma PHP 8.5 (el de Ubuntu 26.04). Corre, pero **no bloquea** (`continue-on-error`) hasta ver qué avisa; antes la CI llegaba solo hasta 8.4.
- ✅ **C2** · `deploy/nginx.conf.example`, `deploy/smoke-test.sh`, `README.md` · el `root` de ejemplo pasa a `/var/www/php/url-routing/public`, que es donde la guía instala el código. **Esto cambia lo decidido en C4 del primer pulido** (allí el valor se dejó igual y se avisó con un comentario): el smoke test reemplaza ahora la ruta nueva.
- ✅ **C3** · `.github/workflows/pruebas-url-routing.yml` · los dos comentarios citan `src/Support/Dominio/FiltroPedidos.php`, donde vive ahora.
- ✅ **C4** · `database/genealogy/migrations/005_...sql` y `006_...sql` · dos comentarios citan `Support/Dominio/Retiros.php` y `Support/Dominio/FiltroPedidos.php`. El `Migrator` no calcula huella de las migraciones, así que cambiar un comentario no afecta a las ya aplicadas.
- ✅ **C5** · `src/Support/Datos/Database/Conexion.php`, `FuncionesSqlite.php`, `tests/Support/ServidorDePrueba.php` y cuatro pruebas de repositorios · los avisos de PHP 8.5: `PDO::sqliteCreateFunction()` y `PDO::SQLITE_DETERMINISTIC` pasan por `FuncionesSqlite::registrar()` (usa `Pdo\Sqlite::createFunction()` cuando la conexión se abre con `PDO::connect()`, PHP 8.4 o más, y el método viejo antes), y `$http_response_header` por `http_get_last_response_headers()` cuando existe (antes de 8.4 la variable vive en `tests/Support/leer-http-antiguo.php`, que solo se carga ahí, porque 8.5 avisa con solo ver el nombre). **Solo se probó en PHP 8.3** (camino viejo): el camino nuevo lo prueba la CI de 8.4 y 8.5. También `resources/views/genealogy/persona/show.php` usaba `null` como índice (`$persona['sexo'] ?? ''`): otro aviso de 8.5 que salía por pantalla. Probado con PHP 8.5.13 compilado a mano (SQLite y PostgreSQL): 1505 pruebas, 0 avisos.
- ✅ **C6** · `.github/workflows/pruebas-url-routing.yml` · PHP 8.5 pasa a bloquear: se quita el `continue-on-error` de C1, porque el job pasó en las últimas 4 ejecuciones de `master` tras corregir los avisos (C5).

## Lo que no se hizo
- 🧪 No se corrió el smoke test completo (pide nginx y PHP-FPM, que corre la CI) ni `shellcheck` (no está instalado).
- ⚠️ No se tocó código de la aplicación ni se renombró nada.

## 🧱 Ordenar public/index.php y bin/persona.php (ronda 4)
- ♻️ `public/index.php` baja de 268 a 84 líneas: lo que quedaba al final (las funciones de las vistas: `view`, `enlace`, `esc`, `t`, `fecha`…) pasa a `src/ayudas-de-vista.php`, que `index.php` carga; y el contador de 404 y 301 (`registrar_url` y su aviso) pasa a la clase `App\Support\Rutas\RegistroDeRespuesta`. Las funciones siguen sin existir fuera de una petición (un script, una prueba de unidad), como `ErrorPage` espera.
- ♻️ `bin/persona.php` baja de 224 a 39 líneas: su lógica (leer la orden y las opciones, y un método por comando) pasa a `App\Support\Operacion\PersonaCli`, que devuelve el código de salida. Los mensajes, la salida estándar y la de error son los mismos.
- ➖ `deploy/smoke-test.sh` (491 líneas) no se tocó: es una lista seguida de comprobaciones contra un servidor y una base reales (la CI la corre con PostgreSQL), y aquí no hay `shellcheck` ni cómo correrla entera para comprobar un cambio.
- 🧪 1.378 pruebas OK (6 omitidas, como antes) y PHPStan 2.1 sin errores.

# Cuarto pulido de `url-routing/`

Diagnóstico de lectura y después lo aprobado. D1, D2, D3 y D4 ya existían (primer pulido, #941): no se crearon de nuevo.

## Correcciones
- ✅ **C1** · `deploy/desplegar-vps.sh` · el respaldo previo escribe en `/var/backups` y lee el `.env` (`root:www-data`), y fallaba con un usuario normal. Ahora `mkdir` y `tar` pasan por `_como_root` (directo si ya eres root, `sudo` si no). El respaldo sigue en modo 600.
- ✅ **C2** · `deploy/desplegar-vps.sh` · la simulación (sin argumentos) terminaba con error cuando la máquina no tenía un servicio `php*-fpm`. Ahora avisa y termina bien; con `--aplicar` sigue deteniéndose en ese paso.

## Lo que no se hizo
- 🧪 No se probó en un VPS real: se probó en un clon local con `git`, `composer`, `php`, `systemctl` y `sudo` falsos (usuario normal y root), más `shellcheck -S warning`.
- ➖ `00-CONTEXTO_IA.md` no se tocó: lo cambia #1047.

## 🧱 Partir PagesTest (ronda 5)
- ♻️ `tests/App/Integration/PagesTest.php` (1.949 líneas, 113 pruebas) se parte por tema en siete clases y una base: `PagesTest` (las páginas, sus errores y las marcas para buscadores, 371), `SitemapsTest` (129), `CarritoTest` (291), `AccesoDelPropietarioTest` (341), `PersonasVivasYPrivadasTest` (381), `IdiomasTest` (173) y `BusquedaYFiltrosTest` (237). Lo que compartían (la base de datos de ejemplo por sitio y las funciones que hacen un pedido) va a la clase abstracta `Tests\Support\PruebaDeSitio`.
- 🧪 Las mismas 113 pruebas y las mismas 1.390 de toda la suite antes y después (`phpunit --list-tests`), con 6 omitidas como antes. Cada clase migra y siembra su propia base de ejemplo (la suite entera corrió en 40 s).

## 🧱 Partir cuatro pruebas más (ronda 6)
- ♻️ `ResponseHeadersTest` (531 líneas) → `ResponseHeadersTest`, `ResponseHeadersFragmentoTest`, `ResponseHeadersSeguridadTest` y `ResponseHeadersSesionTest`, sobre la base `Tests\Support\PruebaDeCabeceras` (el servidor, los tokens y las entregas). `ServidorDePrueba` pasó sus miembros de `private` a `protected` para que las subclases los usen.
- ♻️ `PrivacidadRepositoriesTest` (676) → `PrivacidadRepositoriesTest`, `PrivacidadPersonasTest`, `PrivacidadSucesosTest` y `PrivacidadNacimientoOcultoTest`, sobre `Tests\Support\PruebaDePrivacidad` (las personas de ejemplo, la fecha fija y los ayudantes).
- ♻️ `CopiasTest` (518) → `CopiasTest`, `CopiasPostgresTest`, `CopiasCifradasTest` y `CopiasVigilarYVerificarTest`, sobre `Tests\Support\PruebaDeCopias`.
- ♻️ `DatabaseTest` (449) → `DatabaseTest`, `DatabaseTransaccionesTest` y `DatabaseSqliteFuncionesTest`, sobre `Tests\Support\PruebaDeDatabase`.
- 🧪 Las mismas 1.392 pruebas de toda la suite antes y después (`phpunit --list-tests`).

## 🧱 bin/persona.php como los otros tres scripts (ronda 7)
- ♻️ Las órdenes de `bin/persona.php` pasan de `App\Support\Operacion\PersonaCli` (262 líneas) a `src/Cli/Persona/`, un archivo por tema como `PedidosRetiro`, `Respaldo` y `Solicitudes`: `Argumentos` (leer y comprobar la línea, con el texto de uso), `Consultar` (acceso y resumen), `Suprimir` (suprimir y reaplicar), `Corregir` (rectificar y rectificacion) y `Entrega`. El script reparte la orden, como `bin/solicitudes.php`. Mismos mensajes, misma salida estándar y de error, mismos códigos de salida.
- ➖ `PersonaCli` queda marcada `@deprecated` donde estaba: ya nadie la usa, y el código sin uso no se borra.
- 🧪 `PersonaCliTest` (19 pruebas, corre el script de verdad) pasa sin cambios; la suite entera, 1.390 pruebas con 6 omitidas como antes, y PHPStan 2.1.56 sin errores.

## 🚫 Revisión del módulo de exclusiones (panel `/x/` y formulario `/q/{id}/`)
| Ítem | Qué se hizo | Dónde |
|---|---|---|
| C1 | `00-CONTEXTO_IA.md` ya no dice que faltan el formulario y el panel | #1144 |
| C2 | `panel.php`: «la ve nadie más aquí» → «no la ve nadie más aquí» | #1144 |
| C3 | Una línea en el registro cuando el tope de pendientes cierra el formulario | #1152 |
| C4 | Una sola solicitud abierta por persona: índice único parcial (migración 018) y `solicitarSiLibre()`; el equivalente de `personas-especiales/` (su 005) va en otro PR | #1152 |
| C5 | Una línea cuando llega una credencial que no coincide (aviso, no límite) | #1152 |
| D4 | `02-PENDIENTES.md` recoge lo abierto: enlazar el formulario y la pregunta 34 | #1144 |

## 🧱 Ayudantes y módulos del código de exclusiones (ronda 8)
- ♻️ `tests/Support/ConPeticiones.php`: la base propia por prueba y el pedido por proceso que `ExclusionPanelTest` y `ExclusionSolicitudTest` escribían cada uno (unos 60 líneas repetidas). Queda listo para `RetiroTest`, `SolicitudTest`, `SolicitudesPanelTest` y `EntregaTest`, que tienen la misma forma con otra firma (`bool $propietario`).
- ♻️ `tests/Support/ConExclusiones.php`: `excluir()`, que estaba copiada en `ExclusionPrivacidadTest` y `FusionRepositoryTest` y escrita a mano dos veces en `ExclusionEnTodasLasConsultasTest`.
- ♻️ `ExclusionRepositoryTest` (322 líneas) → `ExclusionRepositoryTest` (transiciones), `…ValidacionTest` y `…ListasTest`, sobre `Tests\Support\PruebaDeExclusionRepository` (la persona, la hora y los dos motores).
- ♻️ `ExclusionSolicitudController` (105) saca los dos topes a `ExclusionSolicitud/Cupo`; `Exclusion/Decisiones` (107) saca el cambio de estado con su evento a `Exclusion/Historial`.
- ♻️ `_partials/exclusion-etiquetas.php`: las palabras de las listas cerradas, que el panel y el formulario escribían cada uno; `ExclusionEtiquetasTest` comprueba que tienen justo las claves del repositorio.
- 🧪 La suite entera, 1.629 pruebas con 1 omitida como antes (la nueva es la de las etiquetas), y PHPStan 2.1 sin errores.

## 🧱 Las pruebas de extremo a extremo comparten `ConPeticiones` (ronda 9)
- ♻️ `RetiroTest`, `SolicitudTest`, `SolicitudesPanelTest` y `EntregaTest` usan `Tests\Support\ConPeticiones` en lugar de su propio `pedir()`, `formulario()`, `db()` y la base temporal (unas 60 líneas repetidas en cada una: -179 líneas en total). La credencial del propietario pasa de `propietario: true` a `secreto: self::TOKEN`, y el `OWNER_TOKEN` va en `entornoBase()`.
- ♻️ `ConPeticiones::sembrar()` ya no es abstracto: vale vacío, y solo las pruebas que agregan datos la redefinen.
- 🧪 La suite entera, 1.629 pruebas con 1 omitida como antes, y PHPStan 2.1 sin errores. Sin el `OWNER_TOKEN` en `entornoBase()`, `RetiroTest` falla.

## 🧱 Las pruebas largas de las exclusiones, por tema (ronda 10)
- ♻️ `AccessPolicyRevisorTest` (272) → tres (credenciales, configuración del token y sesión), sobre `Tests\Support\PruebaDelRevisor` (los dos tokens, el entorno limpio y las cabeceras).
- ♻️ `ExclusionPanelTest` (230) → tres (quién entra, acciones y registro/sesión), sobre `PruebaDelPanelDeExclusion`.
- ♻️ `ExclusionSolicitudTest` (202) → dos (el formulario y sus límites), sobre `PruebaDelFormularioDeExclusion`.
- ♻️ `ExclusionPrivacidadTest` (170) → dos (ocultar y lo que la base rechaza), sobre `PruebaDeExclusionPrivacidad`.
- ♻️ `ConColaDeExclusion`: la cola vacía antes de cada prueba y `repo()`, que repetían los dos panel/formulario. `ConPeticiones` y `ConExclusiones` pasan sus métodos de `private` a `protected` para que las bases los vean.
- 🧪 Mismas 1.629 pruebas y las mismas 13.948 aserciones (1 omitida como antes); PHPStan 2.1 sin errores.

## 🧰 Helpers, menos repetición y archivos más cortos (ronda 11)
- ✨ `App\Support\Nucleo\Tiempo`: `marca()` (el texto de una columna TIMESTAMP), `dia()`, `haceMeses()`, `haceDias()`, `horasDesde()`, `diasDesde()` y los tres formatos en UTC (`utcIso`, `utcHttp`, `utcDia`). Sustituye 19 `date('Y-m-d H:i:s', $ahora ?? time())` escritos a mano, las dos copias privadas de `fecha()` (en `RetiroRepository` y `Exclusion/Validacion`), los tres cálculos de «hace N meses» (con `?: 0` en dos y una excepción en el tercero: ahora todos lanzan, que es lo único que no se puede ignorar) y las cuentas de horas y días de los listados.
- ✨ `App\Cli\Opciones` (`entero()` y `valor()`): lee `--nombre=valor` en los cuatro `Argumentos` de `bin/` en vez de una expresión regular por opción. `Respaldo/Combinacion` recoge las reglas de qué opciones van juntas, que estaban dentro de `Argumentos` (113 → 81 líneas).
- ✨ `App\Support\Web\SitioUrl::de()`: la dirección pública de un sitio, de su clave del `.env` o de la petición. Estaba escrita tres veces; la del panel de solicitudes además se fiaba de la cabecera `Host` tal cual, y ahora pasa por `HostParser::origen()`, que solo acepta un nombre de host.
- ✨ `App\Support\Datos\Identificador` (`alias()`, `palabra()`, `columna()`): lo que se interpola en un SQL. Salen de `Privacidad` (139 → 124 líneas, casi todas de documentación) y `RetiroRepository::sqlRetirado()` también las exige ahora, que no lo hacía.
- ✨ `Controllers/Concerns/ConLimites`: `sinCupoPorHora()` y `demasiados()` (la 429 con `Retry-After`). Estaban escritas en los controladores de retiro, solicitud, exclusión y entrega; se quitan las tres copias de `demasiados()` y el bloque de `RateLimiter` de cada uno. Mismas respuestas, mismos títulos.
- ✨ Ayudas de las vistas: `et()` (= `esc(t())`, 25 usos), `campo_csrf()` (el `<input>` de la ficha, idéntico en 18 formularios) y `vista_con_error500()`. `src/ayudas-de-vista.php` (154 líneas) pasa a un cargador de 13 líneas y cinco archivos por tema en `src/ayudas/` (`vista`, `enlaces`, `textos`, `formato`, `peticion`).
- ♻️ `ArchivosController` (123 → 76) saca `indice()` y `parte()` a los rasgos `Archivos/Indice` y `Archivos/Partes`, como ya hacía con `Xml`.
- 🧪 `TiempoTest`, `OpcionesTest`, `SitioUrlTest`, `IdentificadorTest` y `AyudasDeVistaTest` (+20 pruebas: 1.395 → 1.415). Los tres scripts de `bin/` (`pedidos-retiro`, `solicitudes`, `copias`) y `bin/persona.php` se compararon con los de `master` en 78 invocaciones (opciones válidas, errores de uso, `--ocultar`, `--depurar`, `--solo-*`, `--vigilar`, `--verificar`) sobre la misma base: misma salida, mismo error, mismo código de salida y misma base después. PHPStan 2.1.56 sin errores.
- ✨ `Web\FormularioPublico` (`CAMPO_TRAMPA`, `detalleInvalido()`, `contactoInvalido()`) y `campo_trampa()`: el señuelo para robots y la validación del texto libre y el correo, que repetían los controladores y las vistas de retiro, solicitud y exclusión.
- ♻️ `usuario()` y `conUsuario()` pasan a `ConPropietario`, junto a `sinUsuario()`: estaban copiadas en las dos `CuentaController` (genealogía y POS).
- ➖ `PersonaCli` (`@deprecated`) no se tocó, ni sus `date()`.

## 🧱 Las pruebas más largas, por tema (ronda 11b)
- ♻️ `PedidosRetiroCliTest` (387) → cinco, sobre `PruebaDePedidosRetiroCli` (la base SQLite, el comando y un pedido con su antigüedad).
- ♻️ `SupresionRepositoryTest` (382) → tres, y `PersonasVivasYPrivadasTest` (380) → cinco, sobre `PruebaDePersonasOcultas` (los datos que ninguna página puede nombrar y la marca de «viva» de Carlos).
- ♻️ `RetiroRepositoryTest` (346) → cuatro, sobre `PruebaDeRetiroRepository`; `AccesoDelPropietarioTest` (340) → cuatro; `PersonaCliTest` (334) → cuatro, sobre `PruebaDePersonaCli`.
- 🧪 Mismas 1.629 pruebas y 13.948 aserciones (1 omitida como antes); PHPStan 2.1 sin errores. Ninguna clase nueva pasa de 125 líneas (la mayoría, de 100).

## 🧱 Las pruebas más largas, por tema (ronda 12)
- ♻️ `PagesTest` (370) → cinco (páginas, direcciones, errores, marcas para buscadores y cabecera). Se quitó su comentario «people who may be alive», que hablaba de pruebas que ya viven en `PersonasVivas*Test`.
- ♻️ `AccessPolicyTest` (296) → cuatro, sobre `PruebaDeAccessPolicy`; `RateLimiterTest` (268) → cuatro, sobre `PruebaDeRateLimiter`; `CarritoTest` (290) → cuatro.
- 🧪 Mismas 1.629 pruebas y 13.948 aserciones (1 omitida como antes); PHPStan 2.1 sin errores.

## 🧱 Las pruebas más largas, por tema (ronda 13)
- ♻️ `GenealogyRepositoriesTest` (300) → cuatro, sobre `PruebaDeGenealogyRepositories`; `PosRepositoriesTest` (276) → tres, sobre `PruebaDePosRepositories`.
- ♻️ `PrivacidadTest` (260) → cuatro, sobre `PruebaDePrivacidadSql` (el entorno limpio y los alias inválidos); `PrivacidadNacimientoOcultoTest` (255) → tres, sobre `PruebaDeNacimientoOculto`. Se quitaron sus dos separadores `// ---`: ahora son los nombres de las clases.
- ♻️ `CopiasCliTest` (254) → tres, sobre `PruebaDeCopiasCli`. `ComandoDePrueba::ejecutarComando()` pasa a `protected`.
- 🧪 Mismas 1.629 pruebas y 13.948 aserciones (1 omitida como antes); PHPStan 2.1 sin errores.

## 🧱 Las pruebas más largas, por tema (ronda 14)
- ♻️ `BusquedaDePersonasTest` (249) → dos, sobre `PruebaDeBusquedaDePersonas` (el catálogo de 60 personas y lo que un visitante debe ver); `PrivadasRepositoriesTest` (248) → tres, sobre `PruebaDePrivadasRepositories`; se quitaron sus separadores `// ---`, que ahora son los nombres de las clases.
- ♻️ `BusquedaYFiltrosTest` (236) → tres; `RetiroTest` (229) → tres, sobre `PruebaDeRetiro`; `RegistroDeUrlsTest` (218) → tres, sobre `PruebaDeRegistroDeUrls`.
- 🧪 Mismas 1.629 pruebas y 13.948 aserciones (1 omitida como antes); PHPStan 2.1 sin errores.

## 🧱 Las pruebas más largas, por tema (ronda 15)
- ♻️ `ResponseHeadersTest` (216) → tres, sobre `PruebaDeCabecerasDeRespuesta` (la huella de una respuesta); `SolicitudesPanelTest` (214) → tres, sobre `PruebaDelPanelDeSolicitudes`; `DatabaseTest` (209) → tres.
- ♻️ `SolicitudRepositoryTest` (209) → tres, sobre `PruebaDeSolicitudRepository`; `EntregaRepositoryTest` (208) → tres, sobre `PruebaDeEntregaRepository`.
- 🧪 Mismas 1.629 pruebas y 13.948 aserciones (1 omitida como antes); PHPStan 2.1 sin errores.

## 🧱 Las pruebas más largas, por tema (ronda 16)
- ♻️ `DatabaseTransaccionesTest` (198) → dos, sobre `PruebaDeTransacciones` (se quitó su separador `// ---`); `ConfigTest` (181) → tres, sobre `PruebaDeConfig`; `RectificacionRepositoryTest` (179) → dos, sobre `PruebaDeRectificacionRepository`; `SolicitudesCliTest` (179) → dos, sobre `PruebaDeSolicitudesCli`.
- ♻️ `EnlacesTest` (189): el rastreador (`enlacesDe`, `semillas`, `recorrer`, `tipos`) pasa a `Tests\Support\ConRastreoDeEnlaces`, que cualquier prueba que quiera seguir los enlaces de un sitio puede usar.
- 🧪 Las cinco conservan sus 72 pruebas y 961 aserciones; la suite completa (1.652 sobre el `master` de ahora) y PHPStan 2.1 pasan.

## 🔗 El formulario de exclusión se enlaza desde el pie de cada persona
- 🔗 El pie de toda página de persona que existe (visible, enmascarada, retirada o excluida: todas dan 200) lleva «Pedir que no se muestre esta persona» → `/q/{id}/`. Es el mismo enlace en todas, así que su presencia no delata cuáles están excluidas. No sale en una página que no existe, en la portada ni para el propietario (decide desde `/x/`). Decidido por la persona a cargo: pie de las páginas de persona, no una página de ayuda aparte.
- 🌐 Texto nuevo `layout.pedir_exclusion` en `spa` y `eng`; la plantilla (`genealogy/_layout.php` y `_layout.php`) lo pinta tras «Pedir ver, corregir o borrar mis datos».
- 🧪 `ExclusionEnlaceTest` (3 pruebas): el enlace sale igual en una persona libre y en una excluida (200 las dos, y de la excluida no sale su nombre), y no sale en un 404, en la portada ni para el propietario. Quitar el enlace o la condición del propietario hace fallar la prueba.

## ✂️ Cuatro archivos de `src/` bajan de 100 líneas
- 🔒 `Support/Privacidad.php` (124 → 100): la regla de lo que ve cada quien pasa al docblock de `Vistas`, y la explicación de `porFila()` al de `Causas::existePersona()`, donde se usa. `Causas` (116 → 80) cede «oculta / visible / retirada / excluida» al trait nuevo `Ocultas` (60). `Vistas` (103 → 69) deja `sucesos()` y `registros()` en `VistasDeSucesos` (72).
- 👤 `Controllers/Genealogy/Cuenta/Solicitudes.php` (109 → 63) cede la entrega con clave y la simulación de una corrección a `AccionesDeSolicitud` (63).
- 🗑️ `Repositories/Genealogy/Retiro/Mantenimiento.php` (108 → 75) cede `avisarNuevos()` al trait nuevo `Avisos` (48).
- 🧪 Sin cambio de comportamiento: la única prueba que se toca es `PrivacidadSinAtajosTest`, cuya lista de sitios que leen las tablas reales ahora nombra `VistasDeSucesos.php` (4 lecturas) en vez de contarlas en `Vistas.php`. Las mismas 1655 pruebas (14058 aserciones: dos más, por la fila nueva de esa lista).

## 🧰 Consola, aciertos de rutas y el marco de las páginas en partes (ronda 17)
- ✨ `App\Cli\Consola` (`error()`, `salir()`, `oUso()`, `baseNoLista()`): lo que los scripts de `bin/` y las clases de `src/Cli/` decían a mano cuando algo salía mal (`fwrite(STDERR, …)` seguido de `return N` o `exit(N)`, 28 veces; el bloque «si `Argumentos::leer()` devolvió texto, escríbelo y sal con 2», 4 veces; el aviso «falta correr bin/migrate.php», 4 veces). Los códigos 1 (no se pudo) y 2 (uso o base no lista) tienen nombre: `Consola::FALLO` y `Consola::USO`.
- ♻️ `Routing/ResolvesActions::acierto()`: las tres estrategias de rutas (`ByLength`, `Place`, `Reserved`) terminaban igual (resolver la acción, devolver null si no existe, armar controlador, método y parámetros); ahora es una línea cada una.
- ♻️ `resources/views/_layout.php` (150 → 80 líneas) reparte lo que nunca cambia en `_partials/estilos.php`, `datos-estructurados.php` y `barra.php`. El HTML sale igual: se pidieron 82 direcciones de los dos sitios a `master` y a esta rama y los cuerpos coinciden byte a byte, salvo la ficha CSRF, que es aleatoria en cada petición.
- 🧪 `ConsolaTest` (4 pruebas, en un proceso aparte). `bin/` se comparó con `master` en 71 invocaciones (más las de base no lista), con un control negativo que sí detectó una diferencia de código de salida.
- ➖ No se tocaron los dos `fusionar()` (`FusionRepository`, `FusionGrupoRepository`): comparten la forma pero no el contenido, y un helper no habría quitado nada.

## ✂️ `AccessPolicy` y `Router` bajan de 100 líneas
- 🔐 `Support/Seguridad/AccessPolicy.php` (184 → 94) sigue siendo la misma fachada estática, con las mismas constantes y métodos públicos. Lo del propietario (`esPropietario()`, `configurado()`, `renovar()`, `recordar()`, `marcaDeSesion()`, `sesionValida()`) pasa al trait `AccessPolicy\ComoPropietario` (71) y lo del revisor al trait `AccessPolicy\ComoRevisor` (50). Quedan en la clase las constantes, `tokenValido()`, `credencial()`, `autoriza()`, `marcarPrivada()`, `ocultar()` y `pedirCredenciales()`.
- 🧭 `Support/Rutas/Router.php` (124 → 72) cede `dispatch()`, `resolve()`, `callController()`, `handleNotFound()` y `handleError()` al trait `Despacho` (70). Los métodos siguen siendo `protected`, así que las pruebas que extienden `Router` los reemplazan igual.
- 🧪 Sin cambio de comportamiento ni de pruebas.

## ✂️ Cinco archivos más de `src/` bajan de 100 líneas
- 🗑️ `Repositories/Genealogy/SupresionRepository.php` (123 → 84): `acceso()`, `oculta()`, `resumenLegible()`, `resumen()` y `menciones()` (solo leen) pasan al trait `Supresion\Lecturas` (44); la lista de lo que se borra, al docblock de `Supresion\Constancias` (97), que es donde se anota.
- 🔗 `Support/Rutas/RegistroDeUrls.php` (117 → 91): `resumen()` pasa al trait `Registro\Resumen` (41), junto a `Forma` y `Archivos`.
- 🛒 `Controllers/POS/Carrito/Cambios.php` (109 → 79): `quitar()` y `vaciar()` pasan al trait `Carrito\Quitados` (43).
- 💳 `Controllers/POS/Checkout/Pasos.php` (112 → 64): `confirm()` pasa al trait `Checkout\Confirmacion` (63).
- ✉️ `Repositories/Genealogy/Supresion/ResumenLegible.php` (108 → 63): las frases que solo cuentan (sucesos, familiares, colecciones y los ayudantes `cantidad()` y `contarPor()`) pasan al trait `Supresion\Frases` (61).
- 🧪 Sin cambio de comportamiento ni de pruebas.

## ✂️ Los últimos ocho archivos de `src/` bajan de 100 líneas
- 💾 `Support/Operacion/Copias.php` (107 → 98): el cuerpo de `rotar()` pasa a `Copias\Archivos::rotar()`, junto a `copias()`; `Copias::rotar()` solo delega.
- 🗑️ `Repositories/Genealogy/Supresion/Borrado.php` (107 → 90): `marcarCambiadas()` pasa al trait `MarcaDePaginas`.
- 👤 `Controllers/Genealogy/Persona/Pestanas.php` (107 → 57): lo que comparten las pestañas (`pestana()`, `salvoOculta()`, `codigoDe()`) pasa al trait `ConPestana`; en `Pestanas` quedan las cuatro pestañas.
- 🛒 `Repositories/POS/OrdenRepository.php` (105 → 58): `insertar()` pasa al trait `Orden\Alta`.
- 🧭 `Support/Rutas/TablaDeRutas.php` (103 → 42): la sección de un sitio y sus ayudantes pasan al trait `Tabla\SeccionDeSitio`.
- 🌳 `Support/Dominio/GedcomExporter.php` (103 → 76): armar las familias pasa al trait `Gedcom\Familias`.
- ⏱️ `Support/Seguridad/RateLimiter.php` (102 → 100): solo se acorta el comentario de `VENTANA_MAXIMA`.
- 🔐 `Controllers/Concerns/ConPropietario.php` (102 → 72): el usuario fijo de la cuenta (`usuario()`, `conUsuario()`, `sinUsuario()`) pasa al trait `ConUsuarioFijo`, que `ConPropietario` usa; los controladores no cambian.
- ✅ Con esto, ningún archivo activo de `src/` pasa de 100 líneas (`QueryCache` y `PersonaCli` están `@deprecated`). Sin cambio de comportamiento ni de pruebas.

## 🔚 Un salto de línea final ya no pasa por válido
- 🐞 En PHP, el `$` del final de una expresión regular también acepta un salto de línea final. `Constancias::rectificar()` anotaba `"personas.apellidos\n"` tal cual en el registro de correcciones; ahora lo rechaza (`\z`).
- 🛡️ El mismo cambio en las guardas que usan el texto entero: `Identificador` (alias, palabra y columna), `Sentencias`, el nombre de sitio de `Respaldo` y la clave pública de `Cifrado`.
- 🔍 Las rutas no estaban afectadas: el router no decodifica la dirección, así que un `%0A` nunca llega como salto de línea.
- 🧪 2 pruebas nuevas y 3 casos más en pruebas que ya estaban.

## 🔤 La búsqueda encuentra más apellidos europeos sin escribir sus marcas
- 🐞 «serban» no encontraba «Șerban» si la coma de la `Ș` venía como marca aparte (texto pegado desde macOS): `U+0326` faltaba en `Repository::MARCAS_COMBINANTES`.
- 🐞 Faltaban en `Repository::ACENTOS` letras del letón (`ģ ķ ļ ņ`), el eslovaco (`ĺ ľ ŕ`), el lituano (`į`) y el maltés (`ċ ġ`): 20 entradas, contando mayúsculas. El costo por fila con acentos pasa de 10 a 11 µs; el de las demás no cambia.
- 📝 Las vietnamitas siguen fuera, y `docs/DATABASE.md` dice por qué.
- 🧪 6 búsquedas más en `BusquedaSinAcentosTest`.

## 📈 PHPStan nivel 8 (#1252)
- ✅ `phpstan.neon.dist` sube del nivel 7 al 8: 13 avisos de `string|null` donde se pedía `string`, sin `@phpstan-ignore` ni casts para callarlos.
- 🧭 `LugarController::render()` responde el error en vez de pasar una ruta `null` al repositorio; `Minificacion::minifyCss()` y `minifyJs()` conservan el texto anterior si `preg_replace` falla (`?? $css`) en vez de borrarlo; `Credenciales::coincide()` y `Recuerdo::valido()`/`recordar()` comprueban `$token !== null` antes de `hash_equals` y de `marca()`.

## 🔤 Dos errores de UTF-8 y menos `$_SERVER` repetido (#1381)
- 🐞 `UrlHelper::escape()` devolvía **texto vacío** si el texto traía un solo byte que no es UTF-8 (sin `ENT_SUBSTITUTE`), en los 276 sitios donde se usa: un nombre con un byte malo desaparecía de la página. Ahora ese byte sale como U+FFFD y el resto se conserva.
- 🐞 `RequestValidator::validateString()` cortaba con `substr` y podía dejar media «ñ» al final; ahora usa `mb_strcut`, que mantiene el tope en bytes sin partir caracteres.
- ♻️ `ConPeticion::esPost()` sustituye `$_SERVER['REQUEST_METHOD'] === / !== 'POST'` en 10 archivos (varios lo leían sin el `?? 'GET'`), y `ConPeticion::rutaPedida()` el `strtok($_SERVER['REQUEST_URI'] ?? '/', '?')` repetido en `GrupoController` y `ConBusqueda`. `Cache/Mantenimiento`: `$now` pasa a `$ahora`.
- 🧪 2 casos más en `UrlHelperTest` y 2 aserciones en `RequestValidatorTest`.

## 📜 El log conserva el contexto y `Tiempo::HORA` y `Tiempo::DIA` (#1387)
- 🐞 `Logger::log()` hacía `json_encode($context)` sin flags: con un solo byte que no es UTF-8 en el contexto devolvía `false` y la línea quedaba en ` | ` sin nada. Ahora usa `JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR`.
- ♻️ `Tiempo::HORA` (3600) y `Tiempo::DIA` (86400) en vez de números sueltos en `Registro/Resumen`, `Registro/Archivos`, `EntregaRepository`, `RetiroController`, `SolicitudController` y `Sesion/Ciclo`. El valor no cambia.
- 🧪 Una prueba nueva en `LoggerTest`.
- ➖ `Apm/Envio.php` tiene el mismo patrón de `json_encode` sin flags, pero es código `@deprecated`: se deja.

## ♻️ Menos código repetido: vistas, formularios públicos y avisos
- 🧰 `src/ayudas/elementos.php` (`ancla()`, `ancla_persona()`, `ancla_suceso()`, `ancla_lugar()`, `nombre_completo()`, `lista_de_enlaces()`), `secciones.php` (`secciones()` y de dónde salen sus direcciones) y `formularios.php` (`campo_oculto()`, `campo_opciones()`, `error_de_campo()`, `error_descrito_en()`; `campo_csrf()` y `campo_trampa()` se mudan ahí desde `peticion.php`). Todas escapan lo que reciben.
- 🧭 Las diez barras de secciones (persona, lugar, apellido, orden, cuenta…) usan `secciones()`; las listas de enlaces, `lista_de_enlaces()`.
- 📄 `_partials/listado.php` y `_partials/error.php` sirven a los dos sitios; `personas-agrupadas.php`, a ascendencia, descendencia y vínculos; `detalle-y-contacto.php`, a los formularios de retiro y de datos; `cuenta/_contacto.php` y `_decision.php`, a las dos colas de la cuenta; `exclusion/_historial.php`, a las dos listas de su panel.
- 📨 `Concerns\ConFormularioPublico::responderFormulario()`: el recorrido que repetían retiro, solicitud y exclusión (mostrar, CSRF, trampa, 422, recibir). `ConPeticion::paginaSinEnviar()` lo hace para los demás formularios, y `Cuenta\DecisionEnviada` lee la decisión de las dos colas.
- 📣 `Repositories\Base\AvisoUnico`: anunciar cada fila una sola vez, que tenían igual los pedidos y las solicitudes. `resumen()` (uno por repositorio) da los tipos de cada fila.
- 🔎 `Sql::contiene()` (= `sinAcentos()` + `LIKE_ESCAPED`, 9 usos), `Router::typeForId()` y un `repo()` en seis controladores.
- 🗄️ `_partials/error-de-campo.php` queda `@deprecated`: ya nadie lo incluye.
- ℹ️ Único cambio de contenido posible: un enlace sin nombre en la base muestra su dirección en vez de quedar vacío.
- 🧪 Se pidieron 167 páginas a `master` y a esta rama (visitante, propietaria, revisor, formularios con errores y la compra): mismo texto, enlaces, estado y cabeceras; en 72 cambian solo los espacios del HTML. Pruebas nuevas: `ElementosDeVistaTest` y `ActionCodeTest::testTheDigitsOfAnIdSayItsType`.

## ♻️ Segunda pasada de código repetido: tablas, búsquedas y formularios
- 📊 `tabla()` (`src/ayudas/tablas.php`): encabezado, filas, clase por columna, pie y frase de vacío. La usan nueve vistas que escribían todo eso a mano.
- 🔎 `Repositories\Base\Busqueda` separa de `Sql` lo de buscar texto y añade `filasQueContienen()`: la consulta de siete buscadores, con su patrón y su página.
- 📨 `Concerns\ConFormulario` reúne lo de los formularios que estaba en `ConPeticion` y añade `exigirMetodoDeFormulario()` (10 usos); `ConRespuestas::redirectConAviso()` (15 usos); `FormularioPublico::errores()` y `detalleYContacto()` para retiro y solicitud.
- 🧰 `Consola::cuantos()` para los plurales de cinco avisos de `bin/`, `Listo::noListo()` para los tres 503 de `/ready` y un `repo()` en `OrderController`.
- 📝 `Sesion/Ciclo::isValid()` decía que ni una prueba la llamaba: la llama `SessionManagerTest`.
- 🧪 Las mismas 167 páginas que en la pasada anterior dicen lo mismo que en `master`, y los 48 usos de `bin/` comparados, también. Dos pruebas nuevas.

## ♻️ Menos código repetido: copias y depuración (#1491)
- 💾 `Copias\Archivos::conParcial()`: las copias de SQLite, de PostgreSQL y cifradas comparten el archivo «.parcial» (se escribe, se comprueba y toma su nombre, o se borra si falla).
- 🛠️ `Copias\Procesos::exigir()`: ejecuta una herramienta externa y falla con lo que escribió en stderr. La usan `pg_dump`, `pg_restore`, `psql` y el comando de envío.
- 🧹 `AvisoUnico::selladas()`: las dos `depurar()` (pedidos y solicitudes) sellan las filas igual que los avisos.
- 🧪 `SelladasTest`: una fila que otra corrida ya selló no se cuenta otra vez. `CarritoTest` comprueba el aviso de que falta la dirección. Sin cambio de comportamiento.

## 🗄️ Lo prescindible pasa a `_Garbage/`
- 📦 `PersonaCli`, `AssetOptimizer` (con `Assets/`), `Benchmark` (con `Medicion/`) y `RequestValidator` con su prueba: 745 líneas de código y 103 de pruebas que nada usaba. Lo pidió la persona. Qué era cada cosa y cómo reactivarla, en `_Garbage/README.md`.
- 🧹 Con ellas salen sus dos variables de `.env.example`, su excepción de `phpstan.neon.dist` y sus menciones en la documentación. `Carpetas::publica()` queda `@deprecated`.
- ➖ Se quedan en `src/` el monitoreo (`APM`) y `QueryCache`: podrían servir.

## ♻️ Menos código repetido en las pruebas
- ⚙️ `Proceso` lanza los procesos de verdad (comandos de `bin/` y pedidos al sitio), que seis archivos abrían a mano. Los pedidos de `ConPeticiones` fallan ahora también con un aviso `Deprecated`, como ya hacían los de `PruebaDeSitio`.
- 🗃️ `ComandoConBase` (cuatro comandos con su base SQLite propia), `ConCarpetaDeCopias`, `ConEntornoDeAcceso`, `ConMigracionPendiente` (qué pasa con lo ya guardado cuando llega una migración) y `CatalogoGrande`.
- 🛒 `agregar()` y `verCarrito()` en las pruebas del carrito, y `conUnaOrden()` en las de órdenes.
- 🧪 Las mismas 1679 pruebas que antes, con las mismas comprobaciones.

## ♻️ Tercera pasada de código repetido: guardianes, topes y carrito
- 🔐 `ConFormulario::conPost()` (las cuatro acciones del carrito) y `exigirFormularioDelPropietario()` (las colas `/0/3/` y `/0/4/` y la marca de persona viva) en vez de repetir la comprobación en cada una.
- 🚦 `ConLimites::colaLlena()`: el 429 de «ya hay demasiados esperando», igual en retiro y en solicitud. El de exclusión se queda aparte porque además lo anota en el log.
- 🧭 `ConPeticion::primerSegmento()` (4 usos) y `tipoDeId()` (3 usos).
- 🛒 `Carrito\Cambios::ponerCantidad()` contesta ella misma; antes `agregar()` y `actualizar()` repetían el 400 y la vuelta al carrito.
- 👥 `GrupoController::pagina()`: las tres páginas de un grupo, con su salto si se fusionó en otro.
- ➖ Los `INSERT` de los historiales no se juntan: `ExclusionRepositoryTest` lee ese código para comprobar que un evento escrito no se toca.
- 🧪 Sin pruebas nuevas ni cambios de comportamiento: las 1679 pasan en SQLite y PostgreSQL.

## ♻️ Tercera pasada de código repetido: fusiones, formularios y rutas (#1567)
- 👥 `Fusion\Traspaso`: los pasos que repetían la fusión de personas y la de apellidos. `Sql::contar()`: 15 cuentas de filas; recibe el `FROM …` escrito para que `PrivacidadSinAtajosTest` lo siga viendo.
- 🔐 `abrir_formulario()`: los 17 formularios POST empiezan con su ficha CSRF; una prueba impide escribir uno a mano. También `parrafo()` y `campo_cantidad()`.
- 📥 `cuenta/_encabezado.php` y `_lo-enviado.php` (absorbe `_contacto.php`) para las dos colas. `ConfigValidator` se parte por sección, con los mismos mensajes.
- 🧪 167 páginas, 25 fusiones y 48 usos de `bin/` comparados con `master`: iguales.

## 🎨 Cada variante dice su color y su talla
- ✨ La tabla de variantes de un producto (`/{id}/` y `/{id}/1/`) muestra el color, con su muestra, y la talla de cada una, con enlace a los demás productos que los tienen. El dato ya estaba en `variante_atributos` y nadie lo leía. `ProductoRepository::variantes()` lo trae en una sola consulta más.
- ♻️ `muestra_de_color()` reúne el cuadrito que dibujaban dos vistas.
- 🐞 En un teléfono, todas las páginas eran más anchas que la pantalla (502 px en una de 390) por el buscador del encabezado; también los cuadros de texto y dos tablas. Ahora caben a 360 px; una tabla que no quepa se desplaza sola en su caja (`.tabla`), y hay una prueba de navegador que lo vigila.

## 🏷️ Nombres en español en `Support/Web/` (ronda 16b)
- ♻️ `HostParser`: `parse()` → `analizar()` (y sus claves `host_without_port`/`parts` → `host_sin_puerto`/`partes`), `matchesDomain()` → `dominioQueCoincide()` y `getLocale()` → `idiomaDe()`; las variables internas también.
- ♻️ `ErrorPage`: `page()` → `pagina()`, `body()` → `cuerpo()` y `NOT_FOUND` → `NO_ENCONTRADA`; `Flash::set()` → `guardar()` y `UrlHelper::escape()` → `escapar()`.
- ➖ No se renombran `ServiceLocator::getLocale()` ni la función `get_locale()` (otra clase y otro nombre), ni `UrlHelper::esc()`, que repite el de la función `esc()` de las vistas.
- 🧪 Mismas pruebas antes y después; PHPStan sin errores. Los llamadores (código, vistas, pruebas y documentos) cambian con el nombre.

## 🗃️ `QueryCache` y APM a `_Garbage/` (ronda 17b)

- 📦 A pedido de la persona, lo que estaba `@deprecated` pasa a `_Garbage/` con la misma estructura de carpetas: `QueryCache` (`Datos/QueryCache.php` y `Cache/`, 227 LOC) y `APM` (`Operacion/APM.php` y `Apm/`, 270 LOC), con sus pruebas (109 y 91 LOC). Total 697 LOC en 11 archivos.
- 🧹 Se quita el bloque `APM_*` de `.env.example` (nada lo lee) y se corrigen `README.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
- 🔙 Para reactivarlos, se devuelven a la misma ruta fuera de `_Garbage/`.

## ♻️ Checkout sin bloque repetido y `Carpetas::publica()` a `_Garbage/` (ronda 18)

- ♻️ `CheckoutController::resumenConDireccion()` reúne el resumen del carrito y la dirección de envío, que `Confirmacion::confirm()` y `Pasos::payment()` repetían (6 LOC cada una). Mismo orden de comprobación y mismos avisos.
- 📦 `Carpetas::publica()` (5 LOC, `@deprecated`) pasa a `_Garbage/src/Support/Nucleo/Carpetas.php`, como los métodos retirados de `ServiceLocator`; ya nada la llama fuera de `_Garbage/`.

## 🧽 Revisión: respaldo de las bases y usuario del despliegue
- ✅ C1 · `deploy/desplegar-vps.sh` · antes de migrar copia las dos bases con `bin/copias.php` en `bases-<fecha-hora>`, como `www-data` y sin mandarlas fuera (`COPIAS_ENVIAR` vacío); si falla no sigue. Borra sus copias de bases de más de 30 días (`DIAS_COPIAS`). Antes el respaldo solo traía la carpeta: ni PostgreSQL ni un SQLite en `/var/lib/url-routing`.
- ✅ C2 · `deploy/desplegar-vps.sh` · `git` y `composer` corren como el dueño del clon: con otro usuario `sudo` fallaban. Las funciones comunes pasan a `deploy/ayudas-despliegue.sh`.
- ✅ C3 · `README.md`, `docs/URL_STRUCTURES.md` · las rutas de los textos son `resources/lang/`, no `lang/`.
- ✅ C4 · `docs/DESPLIEGUE.md` · el `php.ini` se cita por versión, no fijo en 8.3.
- 📝 D1, D3 y D4 al día (`00-LEEME.md`, el script y `02-PENDIENTES.md`); D2 no necesitó cambios.
- 🧪 Probado en una instalación de prueba con PostgreSQL y SQLite, con un usuario que no era dueño del clon: copias restaurables, nada enviado fuera, y con la clave de la base mal el script salió con 1 sin tocar el código. No se probó en un VPS real ni en Ubuntu 26.04.

## 📦 Ocho métodos sin uso en producción a `_Garbage/` (ronda 19)

- 📦 A pedido de la persona, 8 métodos públicos (39 LOC) que solo llamaban las pruebas pasan a `_Garbage/` como traits: `Config::getArray`, `Consulta::estaVacio`, `Logger::debug` y `critical`, `AccessPolicy::marcaDeSesion`, `sesionValida` y `renovarRevisor`, y `RateLimiter::sweep`.
- 🧪 Las pruebas que los llamaban usan ahora lo que envolvían: `Recuerdo::marca` y `valido`, `Revisor::renovar`, `Barrido::barrer`, `items() === []`, y el `log()` privado del Logger por reflexión para los niveles sin método. Las dos pruebas de `getArray` se van a `_Garbage/tests/`.
- 🔙 Para reactivarlos, se devuelve el método a su clase (o se usa el trait en ella).

## 📬 Correo para responder a una solicitud de exclusión

- ✉️ `/q/{id}/` pide un correo (decidido el 24 de diciembre de 2026: la ley pide responder por escrito). Va aparte, en `exclusion_contacto` (migración 019); lo ven solo el revisor y el propietario, y no pasa al historial ni al registro.
- 🧹 `php bin/solicitudes.php --depurar` lo borra 12 meses después de verificar o rechazar la solicitud: sirve el cron que ya había.
- 👪 El formulario dice quién puede pedir por una persona fallecida: un familiar hasta el segundo grado o cualquier heredero.
- ♻️ El campo de correo de los tres formularios públicos sale de una sola vista (`_partials/contacto.php`) y de un solo mensaje de error (`FormularioPublico::errorDeContacto()`).

## ⏸️ Bloqueo temporal de una solicitud de exclusión

- ⏸️ Quien pide puede marcar que no se la muestre mientras se resuelve (art. 11 de la ley: dos días hábiles para responder). Marcarlo no oculta nada: el revisor lo aplica en `/x/` cuando comprobó quién es, y termina solo al verificar o rechazar.
- 🗃️ Tabla `exclusion_bloqueo` (migración 020). `Privacidad::sqlExcluida()` la cuenta, así que vale en todas las consultas, el GEDCOM y el sitemap.
- 🔔 `bin/solicitudes.php` y su `--solo-nuevas` avisan de las solicitudes de exclusión (migración 021): cuántas y cuántas piden bloqueo, nunca de quién.

## ♻️ Lo que las pruebas repetían

Solo cambian las pruebas, no `src/`: son las mismas, con las mismas comprobaciones.

- ♻️ `tests/Support/EnCadaMotor.php`: el proveedor `drivers()`, que estaba copiado en 25 clases.
- ♻️ `tests/Support/Siembra.php`: `participa()`, la fila de `suceso_participantes` que se escribía a mano 18 veces.
- ♻️ `tests/Support/ConCarpetaTemporal.php`: la carpeta de trabajo que cuatro clases creaban y borraban cada una.
- ♻️ `TestDatabases::enArchivo()`: la base SQLite migrada y con datos de ejemplo que armaban por separado `ConPeticiones`, `PruebaDeSitio` y `ServidorDePrueba`.

## 🕯️ Quien murió hace menos de 50 años no se muestra

- 🕯️ `Privacidad::sqlReciente()` es una causa más de ocultamiento: vale en la ficha, las búsquedas, los árboles, el GEDCOM y el sitemap. Sale como «Persona privada».
- ⚠️ La marca «Falleció» ya no basta para mostrar a alguien nacido hace menos de 110 años: hace falta una defunción con fecha.
- 🌱 En los datos de ejemplo, la muerte de Antonio pasa de 1977 a 1971, para que las pruebas no cambien de resultado en enero de 2027.

## 🔍 Revisión de errores, módulos y repeticiones (ronda 20)

- 🐞 Se buscaron errores y descuidos en `src/`, `public/` y `bin/` (`$_SERVER` sin `??`, `json_decode` sin validar, `file_put_contents` sin bloqueo, `unserialize`/`eval`/`md5`/`rand`, comparaciones laxas, fechas sin zona, bloques repetidos de 3 y 5 líneas entre archivos): no apareció ningún error.
- 🧹 `AccessPolicy`: se quita un `use App\Support\Web\ErrorPage;` sin uso (quedó de cuando `CUERPO_404` pasó a `_Garbage/`). PHPStan no lo avisa.
- 🧩 `ExclusionRepository` (105 → 67 líneas, el único archivo de `src/` que pasaba de 100): `solicitar()` pasa al trait `Exclusion/Solicitud.php` (55 líneas), como las demás operaciones de esa clase. La API no cambia.
- ♻️ `ArchivoMatchStrategy` y `ReservedMatchStrategy` armaban a mano el mismo acierto `controller/method/params` que ya hace `ResolvesActions::acierto()`; ahora lo llaman (−8 LOC).
- 🧪 Mismas pruebas antes y después; PHPStan sin errores.

## 🔒 Fusiones, exclusiones y plazos (ronda 21)

- 🐞 Fusionar una persona con un pedido de retiro que la ocultaba **la volvía a mostrar**: su id pasaba a redirigir y sus datos salían en la que quedaba. Ahora las dos fusiones (personas y apellidos) se niegan, y también si hay un pedido sin decidir sobre la que desaparece (antes quedaba apuntando a nada). El control es uno solo, en `Fusion/Traspaso::sinPedidosDeRetiro()`.
- 🐞 La fusión dejaba las solicitudes de datos, las correcciones y los pedidos rechazados en el id borrado: no salían en el acceso de la persona que quedaba. Ahora pasan con ella, y el resumen previo los cuenta.
- 🐞 `/q/{id}/` con un id ya fusionado contestaba «Recibimos la solicitud» y la descartaba. Ahora se guarda sobre la persona que quedó.
- 🐞 El formulario de exclusión prometía borrar el correo a los 12 meses aunque `SOLICITUD_CONSERVAR_MESES` dijera otra cosa: ahora muestra el plazo que se aplica.
- ♻️ `bin/solicitudes.php --depurar` usa `Consola::cuantos()` para sus tres plurales (mismos textos). Las pruebas de retiros al fusionar apellidos van a su archivo, con `PruebaDeFusionGrupoRepository`.
- 📝 Faltaba anotar #1666: las tres rutas `lang/` que quedaban en `docs/URL_STRUCTURES.md`.
- 🧪 1.702 pruebas (1 omitida) en SQLite y PostgreSQL, y PHPStan sin errores.

## ✂️ Un visitante ve menos: solo el año, y a nadie sin fechas

- 📅 `Privacidad::sqlFecha()`: un visitante lee solo el año de cualquier fecha, en las páginas, el GEDCOM y los datos para buscadores.
- 🫥 `Privacidad::sqlSinFechas()`: quien no tiene fechas se oculta, salvo que un suceso de hace 110 años o más, suyo o de un descendiente, pruebe que es antiguo. Cambia lo que se hacía antes, por decisión de la persona a cargo.

## 📜 Los textos que nadie ha revisado no se muestran

- 📜 Un visitante no ve un registro, ni la descripción de un suceso, una colección o un apellido, hasta que el propietario lo publique en `/0/5/`. Un texto que cambia vuelve a la cola.
- 🗃️ Migración 022 (`revisado_en` y `revisado_publico` en cuatro tablas). ⚠️ **Al aplicarla se oculta todo lo que ya había.**
- 🧬 `Privacidad::sqlTexto()` quita el texto en la consulta, así que tampoco se adivina buscándolo.

## 🔎 Las fichas no salen en los buscadores

- 🔎 Toda página de genealogía que nombra personas responde `X-Robots-Tag: noindex`, y el sitemap lista solo los lugares. Se decide en `config/routes/genealogy.php` (`noindex` en un tipo o en las acciones de un lugar).
- 📦 El GEDCOM lo baja solo el propietario: a un visitante le responde 401, y ya no ve el enlace.

## 🔒 Los árboles nuevos nacen privados

- 🗃️ Migración 023: `colecciones.publica` vale `FALSE` por omisión. Los árboles que ya existen quedan como estaban. En SQLite necesita la versión 3.35 o más.
- 🔘 La página de edición de un árbol (`/{id}/2/`) tiene un botón para publicarlo o hacerlo privado, y dice cuántas de sus personas ve hoy un visitante.
- ✅ Con esto quedan hechas las opciones B, C, D y E de la evaluación de impacto.

## 🍂 Quien no está en ningún árbol tampoco se muestra

- 🍂 `Privacidad::sqlPrivada()`: una persona es privada si no está en ninguna colección pública. Antes, la que no estaba en ninguna colección se veía. ⚠️ **Al desplegar dejan de verse las sueltas.**
- 🔢 «Mis colecciones» (`/0/1/`) avisa cuántas personas no están en ninguna.

## 🖱️ Poner personas en un árbol, o quitarlas, desde el sitio

- 🖱️ `/{id}/2/` lista a las personas que no están en ninguna colección, busca a las demás por nombre y agrega o quita a las marcadas, solo para el propietario.
- 🔒 Si la colección es pública lo avisa antes: a quien se agregue lo verá un visitante, salvo que se oculte siempre.
- 🧰 Ayudas comunes nuevas: `casilla()`, `postIds()` y `getString()`.

## 🏷️ Nombres en español en `Support/Seguridad/` (ronda 21b)

- ♻️ `SessionManager`: `ensureStarted` → `asegurarIniciada`, `regenerateId` → `regenerarId`, `getCsrfToken` → `tokenCsrf`, `setCsrfToken` → `crearTokenCsrf`, `validateCsrfToken` → `validarTokenCsrf` (y el de `ConFormulario`, que lo llama).
- ♻️ `RateLimiter`: `isAllowed` → `permite`, `checkLimit` → `permiteElPedido`, `retryAfter` → `esperaEnSegundos` (método y propiedad; la cabecera `Retry-After` no cambia), `getClientIp` → `ipDelCliente`.
- ♻️ `HttpSecurityHeaders`: `isHttps` → `esHttps`, `setSecurityHeaders` → `enviarCabeceras`.
- ➖ No se renombran `getInstance()` (la convención del singleton, la usan todas las clases), `start()`/`resume()` ni los nombres de la API de otras carpetas (`Database::execute`, `fetchAll`…), que se hacen por carpeta en otra ronda.
- 🧪 Mismas pruebas antes y después; PHPStan sin errores. 23 archivos, 89 cambios (código, vistas, pruebas y documentos).

## ✏️ Cambiar el nombre y la descripción de un árbol

- ✏️ Se cambian en `/{id}/2/`, solo el propietario. Una descripción nueva no se ve hasta publicarla en `/0/5/`; el nombre se ve enseguida.
- 🚦 Los dos pasan por el filtro de difamación. Un nombre marcado pide confirmar que se leyó; una descripción marcada lo dice en el aviso.

## 🏷️ Nombres en español en `Support/Nucleo/` (ronda 22)

- ♻️ `ServiceLocator`: `getRouter` → `enrutador`, `getDatabase` → `baseDeDatos`, `getUrlHelper` → `ayudaDeUrl`, `getLogger` → `registro`, `getSessionManager` → `sesiones`, `getLocale` → `idioma`.
- ♻️ `Config`: `getInt` → `entero` y `getBool` → `booleano`.
- ➖ Se quedan `Config::get()` y `Container::get()` (61 y varios llamadores, y el nombre es el de cualquier contenedor), `getInstance()` (la convención del singleton), `ConPeticion::getString()` (es de `Controllers/`, otra carpeta) y los de `Logger` (`info`, `warning`, `error`).
- 🧪 Mismas pruebas antes y después; PHPStan sin errores. 24 archivos, 54 cambios.

## 🏷️ Nombres en español en `Support/Datos/` (ronda 23)

- ♻️ `Database`: `execute` → `ejecutar`, `fetchAll` → `filas`, `fetchOne` → `fila`, `fetchValue` → `valor`, `transaction` → `transaccion`, `insert` → `insertar`, `update` → `actualizar`, `delete` → `borrar`, `forSite` → `delSitio` (también en `Migrator`). Lo mismo en `Sentencias` (`insertar`, `actualizar`, `borrar`).
- ♻️ `Migrator`: `migrate` → `migrar`, `pending` → `pendientes`, `seed` → `sembrar`; `Scripts::statements` → `sentencias`.
- ➖ Las llamadas al `PDOStatement` de PHP (`execute`, `fetchAll`) no cambian: son de PDO, no del proyecto. Tampoco los nombres de archivo (`bin/migrate.php`).
- 🧪 Mismas pruebas antes y después; PHPStan sin errores. 196 archivos, 715 cambios (código, pruebas, scripts de despliegue y documentos).

## 🏷️ Nombres en español en `Support/Rutas/Router.php` (ronda 24)

- ♻️ `Router`: `loadConfig` → `cargarConfig`, `dispatch` → `despachar`, `typeLength` → `largoDelTipo`, `typeForLength` → `tipoPorLargo`, `typeForId` → `tipoDeId`, `actionCode` → `codigoDeAccion`, `ACCOUNT_SEGMENT` → `SEGMENTO_DE_CUENTA`.
- ♻️ Los métodos internos de `Router`: `parseSegments` → `leerSegmentos`, `initializeStrategies` → `iniciarEstrategias`, `callController` → `llamarControlador`, `handleError` → `responderError` y `handleNotFound` → `responderNoEncontrada` (solo el de `Despacho`; el de los controladores es de `Controllers/` y no cambia).
- ➖ Se quedan `MatchStrategy::matches()`/`resolve()` y `ConfigValidator::validate()` (los usan 17 y 7 archivos y siguen el patrón de estrategia).
- 🩹 Con el renombrado de `Support/Datos/` (ronda 23), el PR #1801 (cambiar el nombre y la descripción de un árbol) se fusionó después con los nombres viejos: `ColeccionRepository::fijarTextos()` llamaba a `Database::execute()`, que ya no existe, y su prueba también. Se corrigen aquí (`ejecutar`, `fila`).
- 🧪 PHPStan sin errores. 21 archivos, 56 cambios, más esas 3 líneas.

## 🔎 Revisión del 26-dic-2026
- ✅ C3 · `00-CONTEXTO_IA.md` · la regla de fusionar coincide con el `CLAUDE.md` de la raíz.

## 🏷️ Nombres en español en `Controllers/Concerns/` (ronda 25)

- ♻️ `ConRespuestas`: `handleNotFound` → `noEncontrado`, `handleBadRequest` → `peticionIncorrecta`, `handleForbidden` → `prohibido`, `redirect` → `redirigir`, `redirectConAviso` → `redirigirConAviso`, `renderFound` → `mostrarSiExiste`.
- ♻️ `ConPeticion`: `validateId` → `validarId`, `postString` → `textoPost`, `getString` → `textoGet`.
- ➖ Se quedan los nombres de las acciones de los controladores que salen de `config/routes/` (`shipping`, `payment`, `invoice`, `track`…): cambiarlos es cambiar la configuración de rutas y el comportamiento, no solo el nombre. Y los `render()` privados de dos controladores.
- 🧪 Mismas pruebas antes y después; PHPStan sin errores. 45 archivos, 156 cambios.

## 🧭 Índice por tema y rondas únicas (ronda 26)

- 🧭 `01-CAMBIOS.md` (más de 400 líneas) abre ahora con un índice por tema, con un enlace a cada sección.
- 🔢 Los números de «ronda» estaban repetidos porque varias sesiones numeraron a la vez: la 11, la 16, la 17 y la 21. Se deja el primero de cada uno y el repetido lleva una letra (`11b`, `16b`, `17b`, `21b`). Una sección que decía «ronda 17» entre la 11 y la 13 era un 12 mal escrito, y ahora dice 12. Ningún otro documento cita esos números.
- 🔍 Revisión de los documentos largos: ningún documento cita una clase, método o constante que ya no exista, y los comandos, rutas y migraciones que citan existen.

## 🔍 Revisión de errores y repeticiones (ronda 27)

- 🐞 Se buscaron errores y descuidos otra vez, ahora también en las pruebas y en los scripts de `deploy/` (ShellCheck 0.11 a nivel `style`): ningún error. No hay bloques repetidos de 6 líneas en `src/`, `tests/`, `bin/` ni `public/`, ni pruebas sin aserciones (las que «no deben lanzar» usan `addToAssertionCount`).
- 🧹 `deploy/desplegar-vps.sh`: `[ ... ] && A || B` (el aviso SC2015: B correría también si A fallara) pasa a un `if`/`else`. El comportamiento es el mismo.
- ➖ Quedan dos avisos informativos de ShellCheck que no se tocan: SC1091 (no sigue el `source` de `ayudas-despliegue.sh` sin `-x`) y SC2016 (el `php -r '...'` de `smoke-test.sh` lleva comillas simples a propósito).

## 🧪 Apache, proxy inverso y copias del despliegue (ronda 28)

Salió de probar lo que la guía daba como «sin probar» (#1752).

- 🐞 Con Apache, `/health` se podía guardar 30 días (`mod_expires`): un monitor podía seguir leyendo «ok» con el sitio caído. Sale con `no-store`, y el `.htaccess` solo pone caducidad a archivos.
- 🐞 Detrás de un proxy que termina el HTTPS, la cookie del propietario salía sin `secure`, sin HSTS y con enlaces `http`. Ahora se cree `X-Forwarded-Proto: https`, solo de un proxy de `TRUSTED_PROXIES`.
- 🐞 El `.htaccess` reemplazaba `X-Frame-Options: DENY` por `SAMEORIGIN`.
- 🐞 `desplegar-vps.sh` creaba la carpeta de las copias como `root` (el cron diario no podía escribir) y nunca borraba sus `.tar.gz`, que llevan `.env` y `var/`. Ahora los borra a los 30 días, con el visto bueno de la persona.
- 📝 Las rondas 11b, 12, 13, 14 y 15 recuperan su cifra de pruebas, que #1279 había reemplazado por la de la 16, y se quita una línea suelta.

## 🔒 Operaciones a la vez en SQLite y copias fuera del servidor (ronda 29)

Salió de probar lo que quedaba como «sin probar»: Apache con PHP-FPM y HTTPS, un proxy que termina el HTTPS, y las líneas de `cron` de la guía con `rsync`.

- 🐞 Con SQLite, dos operaciones a la vez fallaban con `database is locked` (error 500): de 240 compras simultáneas fallaron 200 y de 240 pedidos de retiro, 189. Una transacción que empezaba leyendo no podía escribir si otro había escrito entre medias, con `busy_timeout` y todo. Ahora pide el turno al empezar (`BEGIN IMMEDIATE`) y las 480 salen bien. También explica el aviso falso de `--solo-nuevos` («¿falta correr bin/migrate.php?») cuando coincidían los tres trabajos de `cron`.
- 🐞 Siguiendo la guía, la copia diaria no se hacía nunca (`www-data` no puede crear la carpeta en `/var/backups`) ni se podía mandar fuera (sin clave SSH ni huella del destino). El paso 11 dice ahora cómo prepararlo.
- 🧹 `.htaccess`: las cabeceras de seguridad van solo a los archivos; con PHP-FPM las páginas las mandaban dos veces.
- 🧪 `DatabaseTurnoDeEscrituraTest` (2 pruebas; sin el arreglo fallan las dos).

## 🔒 Turno para numerar en PostgreSQL y guía de instalación (ronda 30)

- ✅ C1 · `docs/DESPLIEGUE.md` · `vps-setup/` no instala `php8.3-sqlite3`, `sqlite3` ni `composer`: el paso 0 los instala.
- ✅ C2 · `Support/Datos/Conexion/Transacciones.php` · en PostgreSQL, `siguienteNumero()` espera su turno (`pg_advisory_xact_lock`). Antes fallaban compras de productos distintos desde 4 a la vez (27 de 120) y formularios con 12 (8 de 120).
- ✅ C3 · `docs/DESPLIEGUE.md` · los pasos 1 a 3 dicen con qué usuario se hacen y crean antes `/var/www/php`.
- ✅ C4 · `00-CONTEXTO_IA.md` · el ejemplo de `@deprecated` es `UrlHelper::esc()`.
- ✅ D1 y D4 · `00-LEEME.md` trae la primera clonación y `02-PENDIENTES.md` quita la nota resuelta.

## ✂️ Dos archivos de `src/` vuelven a bajar de 100 líneas (ronda 28)

- ✂️ `RevisionRepository` (127 → 93 líneas): sus piezas de SQL y `presentar()` (`leer`, `espera`, `tieneTexto`, `presentar`) pasan al trait `Revision/Consultas.php` (52). Otra sesión lo había hecho crecer con la cola de revisión de textos.
- ✂️ `Privacidad` (104 → 86 líneas): `porFila()`, `ocultaVivas()` y `umbral()` pasan al trait `Privacidad/Opciones.php` (33).
- 🧪 La API no cambia. Mismas pruebas antes y después; PHPStan sin errores. De nuevo ningún archivo activo de `src/` pasa de 100 líneas.
