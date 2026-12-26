# 🧾 Cambios del pulido

| Ítem | Qué se hizo | Dónde |
|---|---|---|
| C1 | El servicio de Java escucha solo en `127.0.0.1` | `servicio-estadisticas-java/ServicioEstadisticas.java` |
| C2 | `.env.ejemplo` con `<<COMPLETAR_BACKOFFICE_BD_CLAVE>>`; el README avisa que la clave por defecto es solo de desarrollo | `.env.ejemplo`, `README.md` |
| C3 | Sin `$http_response_header` (PHP 8.5): `http_get_last_response_headers()` y, antes de 8.4, un archivo aparte | `pruebas/php/interruptores-extremo-test.php`, `pruebas/php/leer-http-antiguo.php` |
| C4 | Funciona como root o con `sudo`, y valida usuario, base y clave antes de armar el SQL | `preparar-postgres.sh` |
| C5 | La cookie de sesión lleva `secure` cuando el pedido llega por HTTPS | `servidor-php/codigo/Auth/Sesion.php` |
| C6 | Espera a los puertos 8081, 8000 y 8082 antes de decir «Listo» | `ejecutar.sh`, `pruebas/php/ejecutar-sh-test.php` (la prueba salta la espera con `ESPERAR_SERVICIOS=0`) |
| C7 | El README dice las extensiones de PHP y qué versiones prueba la CI | `README.md` |
| D1 | `00-LEEME.md` (los pasos de Windows quedan como FALTANTE) | este PR |
| D2 | `00-CONTEXTO_IA.md` | este PR |
| D3 | `deploy/desplegar-vps.sh`: simula por omisión; `--aplicar` respalda el código y la base, `git pull --ff-only` y recompila Java. Sin rsync ni siembra | este PR |
| D4 | `02-PENDIENTES.md` | este PR |

## Lo que no se hizo
- ⚠️ **No se probó** `desplegar-vps.sh --aplicar` en un VPS real, ni el camino de `sudo` de `preparar-postgres.sh`.
- ⚠️ **No se pudo comprobar** PHP 8.3 ni 8.5 aquí: el camino nuevo de C3 (8.4 o más) lo cubre la CI de 8.4.
- ⚠️ **FALTANTE:** pasos de Windows al VPS y cómo se reinician los servicios.

## Revisión de errores
- 🐞 B1 · `servidor-php/codigo/Saneador/MarcaTemporal.php` · `createFromFormat` no falla con un mes 13, un 30 de febrero o las 25 h: las desborda al día siguiente («2026-02-30 25:61:00» pasaba a ser «2026-03-03 02:01:00», «0000-00-00» a un año −1). Ahora una fecha que se desbordó se rechaza (`null`, y la acción se descarta como cualquier fecha inválida).
- 🐞 B2 · `servidor-php/codigo/Saneador/MarcaTemporal.php` · una fecha ISO con milisegundos (`2026-09-03T19:47:10.123Z`, lo que da `Date.toISOString()`) se descartaba entera; ahora se acepta, con `Z` o con huso.
- 🐞 B3 · `servidor-php/codigo/Api/AlertasConfigValidacion.php` (nueva) · `POST /api/alerts-config` guardaba otra cosa con un tipo equivocado: `"umbral": [1,2]` valía 1, `"ip_pais": "false"` valía true y `"alertas": "x"` daba un aviso de PHP. Ahora es un 400 (`alertas_invalidas` o `umbral_invalido`), igual que `FiltroValidacion`. Un tipo de alerta desconocido se sigue ignorando y un umbral fuera de 0 a 100 se sigue acotando. Pruebas nuevas en `pruebas/php/`.

## 🧹 DRY: paginar una consulta
- ✅ D1 · `servidor-php/codigo/Datos/Almacen.php` · `paginar()`: el «COUNT(*) y luego LIMIT/OFFSET» que repetían `AlmacenDatos::usersPage` y `AlmacenAcciones::pagina`, cada uno con su `prepare`, sus `bindValue` y su `execute`. Ahora lo hace una sola función y los dos almacenes dicen solo su SQL.
- ➕ `AlmacenAcciones` junta los parámetros del usuario y del tipo en `parametros()` y usa `ejecutar()` también en `resumenDiario()`; `vincularComunes()` y los `use PDO` que quedaron sin uso se van.
- 🧪 Sin pruebas nuevas: las 211 de integración (que ya cubrían búsqueda con `%`, páginas y filtro por tipo) y las 385 de PHP pasan igual que antes; PHPStan limpio.

## 🧹 DRY: leer una fila o un valor
- ✅ D2 · `servidor-php/codigo/Datos/Almacen.php` · `fila()` (la primera fila o null) y `valor()` (la primera columna o null). Seis almacenes repetían `fetch()`/`fetchColumn()` con su `=== false ? null` o `?: null`: `AlmacenAdministradores`, `AlmacenConfiguracion`, `AlmacenDatos`, `AlmacenFiltros`, `AlmacenIntentosLogin` y `AlmacenNotas`; cada uno queda en una línea.
- ➕ Una sola regla para «no hay fila»: `null`, nunca `false`. El código nuevo ya no tiene que recordar cuál de los dos devuelve PDO.
- 🧪 211 de integración, 385 de PHP y PHPStan, igual que antes.

## 🐞 Errores reproducidos contra la API y el panel
- 🐞 E1 · `interfaz/js/alertas.js` · el panel de alertas se ocultaba entero sin eventos, y con él el botón ⚙: quien apagaba los dos tipos no podía volver a encenderlos. Ahora queda a la vista y dice que no hay alertas, o que están apagadas.
- 🐞 E2 · `Api/Endpoints/SesionEndpoint.php` · `GET /api/login` contaba como intento fallido: cinco imágenes en otra página bloqueaban la IP 15 minutos. Ahora login y logout exigen POST (405).
- 🐞 E3 · `Api/Consulta.php`, `Api/Rutas.php` · daban 500 un texto que no es UTF-8 (`?search=%FF`), una página enorme y un id de filtro de más de 9 cifras. Ahora valen el valor por defecto, y el id da 404.
- 🐞 E4 · `Api/Consulta.php` · `age_max=` o `age_max=abc` valían 0 y comparaban contra nadie; ahora valen el defecto (150).
- 🐞 E5 · `Api/Peticion.php` · un carácter NUL en un texto lo cortaba ahí sin avisar; ahora se quita solo ese carácter.
- 🐞 E6 · `interfaz/js/filtros.js` · un filtro guardado con la edad vacía se aplicaba como 18-65; ahora queda vacía, como se guardó. Al fallar, el aviso dice el motivo del servidor (seis códigos no tenían traducción).
- 🐞 E7 · `interfaz/js/configuracion-alertas.js`, `aplicacion.js` · guardar la configuración no actualizaba el KPI «usuarios con alertas»; y si la configuración no se podía leer, el panel se abría con todo apagado, listo para guardarlo así.
- 🐞 E8 · `aplicacion.js` (elegir una alerta con el buscador en uso dejaba el selector en blanco), `modal.js` (Enter sobre «Cancelar» confirmaba) e `idioma.js` (un idioma guardado desconocido rompía la página).
- 🧹 `Alertas/ReglaDeAlerta.php` (nueva): lo común de las dos reglas; qué tipos hay y cuáles están habilitados se decide solo en `AlmacenAlertas` (antes, en cuatro archivos). También una sola vez: el resolvedor de `Alcance`, los catálogos de `Primitivas`, el 429 del login y la lectura de textos del cuerpo.

## 🔒 Lo que quedaba de esa revisión
- 🐞 E9 · `Datos/AlmacenConfiguracion.php` · la configuración de alertas se guardaba en varias sentencias y un fallo a la mitad la dejaba a medias; `guardarVarias()` la guarda en una sola: todo o nada.
- 🐞 E10 · `Api/Rutas.php` · las siete rutas de solo lectura aceptaban POST como si fuera GET; ahora llevan la marca `lectura` y `publico/index.php` responde 405.

## 🧽 Pulido para el servidor
- ✅ C1 · `datos/generador/base-sembrada.php` · una actualización con una tabla nueva borraba notas y filtros al arrancar; con datos guardados ahora no siembra.
- ✅ C2 · `interfaz/js/nucleo.js` · la API estaba fija en `http://…:8000`; fuera del puerto 8082 usa la dirección del panel.
- ✅ C3 y C4 · `Auth/Proxy.php` (nueva) · detrás de un proxy la cookie salía sin `Secure` y todos compartían el bloqueo de login.
- ✅ C5 · `deploy/desplegar-vps.sh` · el respaldo usa `BACKOFFICE_BD_CLAVE` y no deja un volcado a medias.
- ✅ C6 y C8 · `preparar-postgres.sh` · comprueba que la clave sirve y respeta host y puerto.
- ✅ C7 · `ejecutar.sh` · con un puerto ocupado ya no dice «Listo».
- ✅ C9 · `.env.ejemplo` · se puede cargar sin error de sintaxis.
- ✅ C10 · `00-CONTEXTO_IA.md` · quién fusiona los PR.

## 🪟 Los pasos de Windows al VPS, con git
- 📝 `00-LEEME.md` decía FALTANTE. La persona todavía no tiene servidor y eligió dejar escrito el método con git: fusionar en GitHub, entrar por `ssh` y correr `deploy/desplegar-vps.sh`.
- 🧪 No se probó en un servidor real: queda en `02-PENDIENTES.md`. Cómo se reinician los servicios sigue como FALTANTE.

## CSV sin avisos en PHP 8.4 y 8.5
- ✅ C2 · `datos/generador/escribir-archivos.php` · `fputcsv()` recibe el escape vacío; el archivo que escribe es el mismo.

## 📈 PHPStan nivel 8 y una dirección mal formada que daba 500
- ✅ Error · `servidor-php/publico/index.php` · `parse_url()` devuelve `false` con una dirección mal formada (por ejemplo `///`), y `?? '/'` no lo cubre: `Rutas::resolver()` recibía un `false` y, con `strict_types`, lanzaba un `TypeError` (un 500). Ahora esa dirección se atiende como la raíz.
- ♻️ DRY · `Datos/AlmacenAcciones`, `AlmacenConfiguracion`, `AlmacenDatos`, `AlmacenFiltros` y `AlmacenKpis` leían con `$this->pdo->query(...)->fetchAll()` (10 sitios) aunque `Almacen::ejecutar()` ya existe para eso: ahora lo usan, y un `query()` que devolviera `false` ya no es un tipo posible. `AlmacenDatos::groups()` deja de guardar `$pdo` en una variable solo para eso.
- 🏷️ Tipos · `Almacen::paginar()` y `FormaAlerta::armar()` devuelven `list` de verdad (`array_values`); `AlmacenDatos::groups()` y `AlmacenKpis::resumen()` dan a lo que leen de la base el tipo que prometen sus `@return`; `ClienteEstadisticas::statsVarios()` declara la forma que devuelve el servicio de estadísticas (alias `StatsDeTipo`); `Rutas::resolver()` declara su `handler` como `callable-string`.
- ✅ Análisis · `phpstan.neon.dist` sube del nivel 6 al 8 (16 avisos, ya sin ninguno), y su README dice nivel 8.
- 🧪 421 pruebas de PHP y 231 de integración contra PostgreSQL OK, PHPStan 2.1 nivel 8 sin errores.
