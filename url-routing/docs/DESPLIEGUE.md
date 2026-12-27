# Despliegue

Cómo poner `url-routing` en un servidor y comprobar que quedó bien. Cubre los dos sitios (genealogía y POS), que son la misma aplicación: el `Host` de cada petición decide cuál se sirve.

**Qué está probado y qué no.** Todos los pasos se ejecutaron en un servidor real: **nginx 1.24 con PHP-FPM 8.3 (como `www-data`)**, PostgreSQL 16 y SQLite, también con HTTPS (ver «Cómo se probó» al final). Esa prueba ya es un script que se repite en cada cambio: [`deploy/smoke-test.sh`](../deploy/smoke-test.sh). Apache 2.4 con su `.htaccess` se probó aparte, con `mod_php` y con PHP-FPM, por HTTP y HTTPS, y detrás de un proxy que termina el HTTPS (la CI no lo corre). **No** se probaron: un certificado emitido por una autoridad (certbot), las unidades de systemd ni PHP 8.1 o 8.2. Están marcados donde aparecen.

## Antes de contratar nada: lo que hay que decidir

Para quien instala por primera vez. Cada punto lleva a donde se explica; marca los que ya tengas resueltos.

- [ ] **Dónde vive el servidor: en Chile** (decidido el 24 de diciembre de 2026; con el servidor aquí no hay transferencia internacional de datos). Falta elegir el proveedor, y comprobar que las copias tampoco salgan del país.
- [ ] **Un VPS con Ubuntu 24.04.** (Ubuntu 26.04 no se ha probado: esta guía y la CI son de 24.04 con PHP 8.3, y nombres como `php8.3-fpm` cambian con la versión de PHP.) Es lo que usan los scripts de [`vps-setup/`](../../vps-setup/README.md), y [`vps-setup/docs/DEPLOYMENT.md`](../../vps-setup/docs/DEPLOYMENT.md) los recorre de punta a punta (VPS nuevo, DNS, nginx, PHP-FPM, PostgreSQL y certificado). Esta guía empieza donde esa termina.
- [ ] **Los dominios**: uno para genealogía y otro para el POS (`POS_DOMAINS`, paso 3). Su DNS tiene que apuntar al servidor **antes** de pedir el certificado: sin eso, la autoridad no puede comprobar que el dominio es tuyo.
- [ ] **HTTPS** (paso 5 y [`04-setup-ssl.sh`](../../vps-setup/04-setup-ssl.sh)). El token del propietario viaja en una cabecera: sin HTTPS lo ve cualquiera en la red.
- [ ] **Correo saliente para cron.** Con el ocultamiento automático activado (paso 8), el sitio puede ocultar una página sin que estés mirando; el correo de cron es la forma de enterarte. Sin un servidor de correo (o un relé) configurado, ese aviso no llega y solo te queda mirar `/0/3/`. Pruébalo antes de dar el sitio por listo.
- [ ] **Dónde guardar el secreto del propietario** (`OWNER_TOKEN`). Si lo pierdes, se cambia (paso 10) y se cierran todas las sesiones; si se filtra, es la llave de todo lo privado.
- [ ] **Quién responde por el sitio.** El nombre, el domicilio y el correo de contacto que piden los [términos de uso](../../TERMINOS-DE-USO.md) tienen que ser reales antes de publicar.
- [ ] **Cómo y dónde guardarás las copias de seguridad** (paso 11). Hay un script de copias (`bin/copias.php`, abajo), pero **no corre solo hasta que programes su cron**: una copia que vive en el mismo servidor no sirve si el servidor se pierde.

## 0. Antes de empezar

| Hace falta | Detalle |
|---|---|
| PHP 8.1 o más | Con las extensiones `pdo`, `pdo_pgsql` (y `pdo_sqlite` si algún sitio usa SQLite), `mbstring` y `ctype`. `php -m` las lista |
| Composer | Solo para instalar las dependencias |
| PostgreSQL | Recomendado para genealogía. SQLite basta para el POS de una tienda (ver [`DATABASE.md`](./DATABASE.md)) |
| Nginx o Apache | La raíz web es `public/`, **no** la carpeta del proyecto: ver paso 5 |
| Un certificado HTTPS | El token del propietario viaja en la cabecera `Authorization`. Sin HTTPS lo ve cualquiera en la red |
| Un secreto para el propietario | `openssl rand -hex 32` |

Si el servidor lo armó [`vps-setup/`](../../vps-setup/README.md), ya tiene nginx, PHP-FPM, PostgreSQL y el certificado (`04-setup-ssl.sh`), pero **le faltan tres cosas** que esta guía usa: la extensión de SQLite, el comando `sqlite3` y Composer.

```bash
sudo apt-get install -y php8.3-sqlite3 sqlite3 composer   # con otra versión de PHP, php8.X-sqlite3
sudo systemctl reload php8.3-fpm
```

## 1. El código

Los pasos 1 a 3 se hacen con **tu usuario** (uno con `sudo`), no como `root`. `/var/www` es de `root`, así que primero se crea la carpeta a tu nombre:

```bash
sudo install -d -o "$USER" /var/www/php
git clone https://github.com/lol-protocol/php.git /var/www/php
cd /var/www/php/url-routing
composer install --no-dev --optimize-autoloader
```

`--no-dev` deja fuera PHPUnit: en producción no hace falta.

## 2. Las bases de datos

Cada sitio tiene la suya (sus tablas comparten nombres). Con PostgreSQL:

```bash
sudo -u postgres psql -c "CREATE ROLE genealogia_app LOGIN PASSWORD 'una-clave-larga'"
sudo -u postgres psql -c "CREATE DATABASE genealogia OWNER genealogia_app"
```

Con SQLite, el directorio del archivo debe ser escribible por el usuario de PHP-FPM (SQLite crea además `-wal` y `-shm` junto a la base) y no puede estar dentro de `public/`:

```bash
sudo install -d -o www-data -g www-data -m 750 /var/lib/url-routing
```

Ahí mismo pueden vivir las fechas de los sitemaps (`SITEMAP_ESTADO_DIR=/var/lib/url-routing/sitemaps` en el paso 3; la carpeta la crea la aplicación). Por omisión van al directorio temporal, y con el `PrivateTmp` de PHP-FPM se vacía en cada reinicio: los sitemaps se sirven igual, pero sus `<lastmod>` vuelven a empezar.

## 3. El archivo `.env`

```bash
cp .env.example .env
chmod 640 .env && sudo chown root:www-data .env     # lo lee PHP-FPM; nadie más
```

Qué cambiar (el resto tiene un valor razonable; cada variable está explicada en `.env.example`):

| Variable | Qué poner |
|---|---|
| `OWNER_TOKEN` | El secreto de `openssl rand -hex 32`. Mínimo 20 caracteres. **Sin él, o más corto, todo lo privado queda cerrado para todos, también para ti** |
| `SITE_NAME_GENEALOGY` | El nombre que sale en la cabecera del sitio de genealogía. Vacío: «Genealogía» |
| `POS_DOMAINS` | Los dominios que sirven el POS, separados por comas. Cualquier otro `Host` sirve genealogía |
| `DB_DSN_GENEALOGY`, `DB_USER_GENEALOGY`, `DB_PASSWORD_GENEALOGY` | Por ejemplo `pgsql:host=127.0.0.1;port=5432;dbname=genealogia` |
| `DB_DSN_POS` | Por ejemplo `sqlite:/var/lib/url-routing/pos.sqlite` |
| `LOG_FILE` | Una ruta que PHP-FPM pueda escribir, por ejemplo `/var/log/app/app.log` (el directorio hay que crearlo) |
| `TRUSTED_PROXIES` | Solo si hay un proxy inverso delante: sus IP. A esas, y solo a esas, se les cree `X-Forwarded-For` (para que el limitador vea la IP real) y `X-Forwarded-Proto: https` (si el proxy termina el HTTPS: cookie `secure`, HSTS y enlaces `https`). El proxy tiene que mandar las dos, escribiéndolas él, no copiando las del visitante |
| `DEBUG` | `false` |
| `IDS_DIGITO_VERIFICADOR` | `false`, salvo que **todos** los ids de la base terminen en su dígito de verificación (`bin/id.php`). Se decide antes de abrir el sitio: ver [`URL_STRUCTURES.md`](./URL_STRUCTURES.md#dígito-verificador-opcional-se-decide-antes-de-abrir-el-sitio) |
| `IDIOMAS_ACTIVOS` | Los subdominios de idioma que sirves (`spa,eng` por omisión). Cada idioma que agregues necesita su DNS y su certificado, y sus páginas ya escritas en ese idioma |
| `URL_LOG_DIR` | Dónde se cuentan los 404 y 301 por la forma de la URL (nunca la URL). Por ejemplo `/var/lib/url-routing/urls` para conservar el historial; vacío usa el directorio temporal; `off` lo apaga. Se lee con `php bin/urls-informe.php` |

Las variables del entorno real tienen prioridad sobre `.env`.

## 4. Las migraciones

```bash
sudo -u www-data php bin/migrate.php genealogy
sudo -u www-data php bin/migrate.php pos
```

**Como el usuario de PHP-FPM (`www-data`), no como root.** SQLite crea `pos.sqlite` con el dueño de quien corre el comando: si es root, PHP-FPM puede leer la base pero no escribir, y la primera escritura falla con «attempt to write a readonly database». PostgreSQL no tiene ese problema, pero conviene hacer lo mismo en los dos. `www-data` lee el `.env` (paso 3), así que no hace falta nada más. Si ya la creaste como root: `sudo chown www-data:www-data /var/lib/url-routing/pos.sqlite*`.

**Sin `--seed`**: esa opción carga datos de demostración y es solo para desarrollo. El comando aplica las migraciones pendientes y dice cuáles:

```
genealogy (pgsql): aplicadas genealogy/001_esquema_inicial, genealogy/002_personas_viva, genealogy/003_persona_alias
```

Es seguro repetirlo: lo ya aplicado no se vuelve a aplicar (`sin migraciones pendientes`). Cada migración corre en una transacción.

### El usuario del propietario

Las páginas de cuenta (`/0/`) actúan sobre una cuenta fija: el **usuario 1** de la base de cada sitio. Una base nueva no lo tiene, y sin él `/0/` responde 404 aunque la clave sea la correcta. Créalo en cada sitio:

```bash
psql "dbname=genealogia user=genealogia_app host=127.0.0.1" \
  -c "INSERT INTO usuarios (id, email, nombre) VALUES (1, 'tu@correo.com', 'Tu nombre')"

sudo -u www-data sqlite3 /var/lib/url-routing/pos.sqlite \
  "INSERT INTO usuarios (id, email, nombre) VALUES (1, 'tu@correo.com', 'Tu nombre')"
```

Ese usuario es también el autor de las colecciones y de los aportes que veas en `/0/`.

## 5. El servidor web

La raíz del sitio es **`public/`**. Si apuntara a la carpeta del proyecto, cualquiera podría bajar `.env` y las bases SQLite, y ejecutar `bin/migrate.php`. Ojo: la plantilla genérica de `vps-setup/06_A-setup-php-app.sh` usa la carpeta de la app como `root`; para este proyecto hay que apuntarla a `public/`.

**Nginx** (probado con nginx 1.24 y PHP-FPM 8.3): copia [`deploy/nginx.conf.example`](../deploy/nginx.conf.example) a `sites-available`, ajusta `server_name`, la raíz y el socket de PHP-FPM, y **crea la carpeta de logs**: nginx crea los archivos de log, no la carpeta, y sin ella `nginx -t` falla.

```bash
sudo mkdir -p /var/log/nginx/url-routing
```

Después activa HTTPS (con certbot: `sudo certbot --nginx -d tudominio.com`). **Certbot no se probó**; sí HTTPS con un certificado autofirmado puesto en el mismo bloque `server`, que es donde certbot lo agrega. Nginx pasa la cabecera `Authorization` a PHP-FPM por sí solo; no agregues un `fastcgi_param` que la borre.

**Apache** (probado con Apache 2.4.58, con `mod_php` y con PHP-FPM, por HTTP y HTTPS): `DocumentRoot` en `public/`, `AllowOverride All`, y los módulos `rewrite` y `headers`; el `.htaccess` incluido asume que la app vive en la raíz del dominio (`RewriteBase /`). El `.htaccess` de `public/` trae la regla que entrega `Authorization` a PHP; si el paso 6 da 401 con la clave correcta, empieza por ahí. La cabecera `Server` no se puede quitar desde el `.htaccess`: pon `ServerTokens Prod` en la configuración de Apache.

**La hora de la sesión del propietario** (ver [`ACCESO.md`](./ACCESO.md)): en Debian y Ubuntu un cron borra las sesiones inactivas según el `php.ini`, que trae 24 minutos. Sube `session.gc_maxlifetime = 3600` en `/etc/php/<versión>/fpm/php.ini` (`8.3` en Ubuntu 24.04; `ls /etc/php/` dice la tuya); sin eso la sesión se pierde antes de la hora que dice el paso 7.

Después de cambiar la configuración, recarga el servicio (`sudo nginx -t && sudo systemctl reload nginx`) y PHP-FPM (`sudo systemctl reload php8.3-fpm`; con otra versión de PHP, el nombre del servicio cambia).

## 6. Comprobar que quedó bien

Con `$D` = tu dominio y `$T` = el valor de `OWNER_TOKEN`:

```bash
curl -s https://$D/health                        # {"status":"ok",...}
curl -s https://$D/ready                         # {"status":"ok","db":"ok","migrations":"applied",...}
curl -s -o /dev/null -w '%{http_code}\n' https://$D/            # 200
curl -s -o /dev/null -w '%{http_code}\n' https://$D/0/          # 401: pide la clave
curl -s -o /dev/null -w '%{http_code}\n' -u x:$T https://$D/0/  # 200 (404 si falta el usuario 1: ver paso 4)
curl -sI -u x:$T https://$D/0/ | grep -i -E 'cache-control|vary|set-cookie|strict-transport'
```

Debe verse `Cache-Control: private, no-store` y `Vary: Authorization`: lo que depende de quién pregunta no se guarda en cachés compartidas. Por HTTPS, la cookie de sesión lleva `secure; HttpOnly; SameSite=Lax` y llega `Strict-Transport-Security`; por HTTP plano, la cookie sale sin `secure`. Quien solo lee páginas no recibe cookie (`curl -sI https://$D/ | grep -i set-cookie` no debe imprimir nada): ver [`ACCESO.md`](./ACCESO.md).

Son dos preguntas distintas. **`/health`**: ¿responde PHP? No toca la base, así que sigue en `ok` aunque la base esté caída (es lo que quiere una sonda de «está vivo»). **`/ready`**: ¿puede servir este sitio? Pregunta a la base del sitio que elige el `Host` y si todas las migraciones están aplicadas; si algo falla da **503** y dice qué (`"db":"down"` o `"migrations":"pending"`), sin más detalle: la razón queda en `LOG_FILE`. Es lo que atrapa un despliegue que olvidó `bin/migrate.php`. Apunta ahí tu monitor, una vez por dominio. Cuenta para el limitador y no abre sesión.

Y que lo que no debe servirse, no se sirve:

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://$D/.env             # 403 (nginx niega todo lo que empieza por punto)
curl -s -o /dev/null -w '%{http_code}\n' https://$D/bin/migrate.php  # 404
curl -s -o /dev/null -w '%{http_code}\n' https://$D/composer.json    # 404
```

| Si ves… | Probablemente |
|---|---|
| `/0/` da **404** | Con la clave correcta y el mensaje «No existe el usuario 1»: falta crear el usuario (paso 4). Sin ese mensaje: `OWNER_TOKEN` falta o tiene menos de 20 caracteres (el log lo avisa con un *warning*) |
| `/0/` da **401** con la clave correcta | El servidor no entrega la cabecera `Authorization` a PHP (regla de Apache, o un proxy que la quita). Con la clave equivocada también da 401: comprueba que no tiene espacios ni saltos de línea |
| Un error de base de datos | El DSN, el usuario o los permisos del directorio de SQLite. El visitante ve solo «500 - Error interno del servidor»; el detalle (sin la clave) queda en `LOG_FILE`. Al volver la base, el sitio se recupera solo |
| `/ready` da **503** | Con `"db":"down"`: la base no responde (DSN, usuario, el servicio parado). Con `"migrations":"pending"`: faltan migraciones, `sudo -u www-data php bin/migrate.php <sitio>` (paso 4) |
| `attempt to write a readonly database` en el log | La base SQLite la creó otro usuario, normalmente root: paso 4 |
| **429** | El limitador: 100 peticiones por minuto y por IP (`/health` no cuenta). Tú también, desde esa IP. La respuesta trae `Retry-After` con los segundos que faltan. Cada IP deja un archivo en el directorio temporal, y el propio limitador borra los de más de una hora (se revisa cada diez minutos). Detrás de un proxy inverso sin `TRUSTED_PROXIES`, todos los visitantes comparten la IP del proxy (se deduce del código; no se probó con un proxy) |
| Un `.env` descargable | La raíz web no es `public/` |

## 7. Usarlo como propietario

- **Navegador:** abre `https://$D/0/`; pide usuario y clave (el usuario da igual, la clave es `OWNER_TOKEN`) y abre una sesión. La sesión caduca a la hora sin actividad (cuenta cualquier página que abras, pública o privada) y a las 12 horas.
- **Marcar a quien vive:** en la ficha de una persona aparece **Privacidad**, solo para ti. Sirve para quien vive pero no tiene fechas, o quien murió sin defunción registrada. Ver [`ACCESO.md`](./ACCESO.md).
- **`curl` o scripts:** `curl -u x:$T …` o `Authorization: Bearer $T`.

## 8. Vigilar los pedidos de retiro

Cualquiera puede pedir el retiro de una página (`/r/{id}/`) y el pedido espera en `/0/3/` hasta que lo decidas: **recibirlo no oculta nada**. Para que no se quede esperando sin que lo veas, hay un script hecho para cron, que manda por correo lo que imprime y no imprime nada si no hay pedidos:

```
# /etc/cron.d/pedidos-retiro   (cron necesita un servidor de correo para mandar el aviso)
MAILTO=tu@correo.com
0 9 * * *     www-data  cd /var/www/php/url-routing && php bin/pedidos-retiro.php
*/30 * * * *  www-data  cd /var/www/php/url-routing && php bin/pedidos-retiro.php --ocultar --solo-ocultados
# opcional: avisa en cuanto llega un pedido (sin esperar al recordatorio de las 9)
*/10 * * * *  www-data  cd /var/www/php/url-routing && php bin/pedidos-retiro.php --solo-nuevos
# opcional: borra el correo y el texto de los pedidos resueltos hace más de 12 meses (RETIRO_CONSERVAR_MESES)
30 3 * * 0    www-data  cd /var/www/php/url-routing && php bin/pedidos-retiro.php --depurar
```

**El aviso inmediato se manda como máximo una vez por pedido:** `--solo-nuevos` marca el pedido como avisado antes de imprimirlo, y lo que cron haga después con esa salida (el correo de `MAILTO`) queda fuera del script. Si ese correo se pierde, el pedido no se vuelve a anunciar por esa vía; lo cubre el recordatorio de las 9, que lista todo lo pendiente y todo lo oculto sin decidir hasta que alguien lo decida. Por eso el aviso inmediato es opcional y **no sustituye** al recordatorio diario.

La primera línea es el recordatorio de cada día: lista lo que sigue esperando **y los pedidos ocultos que nadie ha decidido** (con los días que llevan ocultos; marca los de más de `RETIRO_CONSERVAR_MESES` meses, porque su correo y su texto siguen guardados mientras nadie los decida). Sin esa segunda parte, un pedido que el cron oculta saldría del recordatorio y su página quedaría en 410 para siempre sin que nada lo recordara. El recordatorio lista, nunca decide, y no cambia el código de salida. La segunda es el **ocultamiento automático, que está activado** (decisión del propietario, 26 de octubre de 2026): cada media hora oculta los pedidos que pasaron del plazo sin respuesta, y **solo manda correo en la corrida que ocultó algo**. Sin `--solo-ocultados`, esa línea mandaría el mismo listado cada media hora mientras un pedido espere.

**Aviso de pedidos nuevos (opcional).** La cuarta línea manda un correo **en cuanto llega un pedido**, en vez de esperar al recordatorio de las 9: cada 10 minutos mira si llegó alguno que no haya anunciado y, si lo hay, imprime su número, la página y el motivo (nada de quién lo pidió ni qué escribió, igual que el resto) y lo anota en `pedidos_retiro.avisado_en` para no repetirlo; si no llegó ninguno, no imprime nada y no manda correo. Va solo: no se combina con `--ocultar` ni `--depurar`, no lista lo que espera y no cambia el código de salida (siempre 0). Los pedidos que ya había cuando se aplicó la migración 012 quedan como ya avisados, para que no lleguen de golpe. Es un aviso de mejor esfuerzo: se anota antes de imprimir, así que si el correo de cron se pierde ese pedido no se vuelve a anunciar; el recordatorio diario sigue listando todo lo que espera.

Los pedidos de retiro se marcan con el filtro de difamación si el servidor tiene la carpeta `defamatory-content-review/` junto a `url-routing/` (o `FILTRO_DIFAMACION_DIR` apunta a ella); si no, se guardan sin marcas y el log lo dice. Los topes contra el abuso se cambian con `RETIRO_MAX_POR_HORA` y `RETIRO_MAX_PENDIENTES` en `.env`. Un tope por hora de `0` **no deja entrar a nadie** (responde 429): sirve para cerrar el formulario sin tocar el código; lo mismo vale para `SOLICITUD_MAX_POR_HORA` y `ENTREGA_MAX_POR_HORA`.

El listado tiene número, página, motivo y cuánto lleva cada pedido, y marca `VENCIDO` el que pasó del plazo (`RETIRO_PLAZO_HORAS` en `.env`, 24 horas por omisión). No dice quién lo pidió ni qué escribió: el correo de cron viaja sin cifrar.

**Qué hace el ocultamiento automático.** El pedido que sigue pendiente pasado el plazo deja su página en 410 para los visitantes, como si hubieras elegido «ocultar mientras revisa», y el registro anota que fue automático. Nunca toca uno que ya decidiste, y rechazarlo la vuelve a mostrar. **El costo:** quien pida el retiro de una página puede bajarla si no contestas a tiempo; los frenos del formulario (3 pedidos por visitante y por hora, 10 pendientes por página) limitan cuánto, pero no lo impiden. Si algún día no lo quieres, borra la segunda línea: el recordatorio diario sigue avisando y no se oculta nada.

Código de salida: 0 si nada está vencido, 1 si hay un pedido vencido sin ocultar, 2 si falla (base sin migrar, opción desconocida). Se probó con la base de SQLite y como proceso aparte (`tests/App/Integration/PedidosRetiroCliTest.php`); sus líneas de `cron` se corrieron con `cron` de verdad y un `sendmail` de mentira; **falta un servidor de correo real**.

### Solicitudes de datos (`/s/{id}/`)

Cada página de una persona enlaza a `/s/{id}/`, un formulario para pedir **ver, corregir o borrar sus datos**. **Recibir una solicitud no entrega, cambia ni borra nada**: espera en la base hasta que la atiendes siguiendo [`SOLICITUDES.md`](SOLICITUDES.md). Como el aviso de los pedidos de retiro, hay un script para cron que manda por correo lo que imprime y no imprime nada si no hay nada esperando:

```
# /etc/cron.d/solicitudes-datos
MAILTO=tu@correo.com
5 9 * * *     www-data  cd /var/www/php/url-routing && php bin/solicitudes.php
# recomendado: avisa en cuanto llega una solicitud (sin esperar al recordatorio de la mañana)
*/10 * * * *  www-data  cd /var/www/php/url-routing && php bin/solicitudes.php --solo-nuevas
# opcional: borra el correo y el texto de las solicitudes cerradas hace más de 12 meses, y las entregas con clave vencidas hace tanto (SOLICITUD_CONSERVAR_MESES)
40 3 * * 0    www-data  cd /var/www/php/url-routing && php bin/solicitudes.php --depurar
```

El listado dice el número, la persona, el derecho pedido y cuánto lleva, **nunca quién pidió ni qué escribió** (el correo de cron viaja sin cifrar). Eso solo lo muestran `php bin/solicitudes.php --ver=N`, en tu terminal, y el panel **`/0/4/`** (solo para el propietario, con el correo enmascarado y el completo a un clic, como `/0/3/`). Desde el panel también se **crea la entrega con clave** de la persona de una solicitud pendiente (el enlace y la clave se muestran **una sola vez**, igual que con `persona.php entrega`) y se **simula una corrección** (no cambia nada). Se cierran con los botones del panel o con `--atender=N` / `--rechazar=N` (con una nota, o `--nota=`, para tus registros, sin los datos). Los topes contra el abuso son `SOLICITUD_MAX_POR_HORA` (3 por visitante) y `SOLICITUD_MAX_PENDIENTES` (5 esperando por persona), en `.env`.

**Aviso de solicitudes nuevas (recomendado).** `--solo-nuevas` manda un correo **en cuanto llega una solicitud**, en vez de esperar al recordatorio de la mañana: cada 10 minutos mira si llegó alguna que no haya anunciado y, si la hay, imprime su número, el derecho pedido y la persona (nada de quién pidió ni qué escribió) y la anota en `solicitudes_persona.avisada_en` para no repetirla; si no llegó ninguna, no imprime nada y no manda correo. Va sola (no se combina con otra opción) y sale siempre con 0. Las que ya había cuando se aplicó la migración 015 quedan como avisadas, para que no lleguen de golpe. Es un aviso de mejor esfuerzo, como el de los retiros: se anota **antes** de imprimir, así que si el correo de cron se pierde esa solicitud no se vuelve a anunciar; el recordatorio de la mañana sigue listando todo lo que espera. **Falta probarlo con un servidor de correo real** (con `cron` de verdad sí).

**Las solicitudes de exclusión (`/q/{id}/`) van en los mismos dos avisos**, así que no hay otro cron que instalar: cuántas llegaron o esperan y cuántas piden un **bloqueo temporal**, que se responde en **dos días hábiles** (por eso conviene `--solo-nuevas`). No dicen de qué persona son, ni su número: que alguien pida no aparecer ya dice algo de esa persona. Se atienden en `/x/`.

## 9. Actualizar

O con `./deploy/desplegar-vps.sh` (sin argumentos solo simula; con `--aplicar` respalda el código y **las dos bases** (con `bin/copias.php`, en `/var/backups/url-routing/despliegues/bases-*`, sin mandarlas fuera), trae el código, instala, migra y recarga PHP-FPM con el nombre de servicio que encuentre). Si una copia falla no sigue. Borra sus copias de más de 30 días (`DIAS_COPIAS`), las de las bases y los `.tar.gz` del código, pero solo cuando se despliega. Si `/var/backups/url-routing` no existe, la crea para `www-data`, que es quien escribe ahí las copias diarias (paso 11). `git` y `composer` corren como el dueño del clon, así que puede lanzarlo `root` u otro usuario con `sudo`. A mano (sin copia de las bases: antes, `bin/copias.php`):

```bash
cd /var/www/php && git pull
cd url-routing
composer install --no-dev --optimize-autoloader
sudo -u www-data php bin/migrate.php genealogy && sudo -u www-data php bin/migrate.php pos
sudo systemctl reload php8.3-fpm        # vacía el opcache (el nombre lleva la versión de PHP: `systemctl list-units 'php*-fpm*'`)
curl -s https://$D/ready                # debe dar "migrations":"applied"
```

## 10. Rotar o quitar el token

Cambia `OWNER_TOKEN` en `.env` y recarga PHP-FPM. **Cierra todas las sesiones abiertas**, incluida la tuya. Si lo quitas, vuelve a quedar todo lo privado cerrado para todos.

## 11. Copias de seguridad

- PostgreSQL: `pg_dump -Fc genealogia > genealogia-$(date +%F).dump`
- SQLite: `sqlite3 /var/lib/url-routing/pos.sqlite ".backup '/ruta/pos-$(date +%F).sqlite'"`. No copies el archivo suelto con `cp`: con WAL puede quedar incompleto.

Los dos comandos se probaron: la copia de SQLite abre y pasa `integrity_check`, y el volcado de PostgreSQL se restauró en otra base (`pg_restore -d otra_base --no-owner`) con los mismos recuentos de filas. Lo que falta es una copia **automática** y ensayar la restauración en el servidor real, antes de abrir la plataforma al público (ver [`PRIVACIDAD-Y-HONRA.md`](../../PRIVACIDAD-Y-HONRA.md)).

### Política de copias (aprobada)

La **aprobó la persona a cargo el 22 de noviembre de 2026** (30 días, sin cifrar por ahora); no es un plazo legal: la ley pide guardar solo lo necesario, sin dar un número. De ella sale el plazo que dice la respuesta de una supresión (`SOLICITUDES.md`): una persona suprimida **sigue en las copias hasta que la última que la trae se borra**.

- **Cada cuánto:** una copia al día, de la base de genealogía (`pg_dump -Fc`) y de la del POS (SQLite): lo hace `bin/copias.php` (abajo).
- **Cuánto se guardan:** **30 días**; las más viejas se borran, por la fecha que lleva el nombre del archivo. Con eso, quien se suprime desaparece también de las copias a más tardar 30 días después.
- **Dónde:** fuera del servidor (si no, no sirven cuando el servidor se pierde) y con acceso solo del propietario: una copia trae también lo que el sitio oculta (personas vivas, pedidos de retiro con el correo de quien pidió). **Por ahora no se cifran** (decidido el 22 de noviembre de 2026), y por eso el acceso solo del propietario importa más. Cifrarlas sigue siendo posible: `bin/copias.php --cifrar-para=age1…` las cifra con [age](https://github.com/FiloSottile/age) (abajo). Cifrar la **base** en reposo es otra cosa y sigue en la lista de pendientes de `CUMPLIMIENTO-LEY-21719.md`.
- **Al restaurar:** si está cifrada, primero se descifra con la clave privada (abajo); y después `php bin/persona.php reaplicar --confirmar` (arriba), para quitar otra vez a quien se suprimió después de esa copia.
- **Qué falta:** nada de esto corre solo todavía. Elegir dónde se guardan, programar el cron y **ensayar una restauración** (`--verificar`, abajo) con una copia real; hasta entonces el «30 días» es una intención, no una garantía.

### `bin/copias.php`

**Antes de activar el cron, una vez.** Corre como `www-data`, que no puede crear carpetas en `/var/backups` (sin la primera línea no se hace ninguna copia) ni tiene clave SSH para mandarlas a otra máquina:

```bash
sudo install -d -o www-data -m 700 /var/backups/url-routing
# solo si --enviar manda a otra máquina por SSH:
sudo install -d -o www-data -m 700 /var/www/.ssh
sudo -u www-data ssh-keygen -t ed25519 -N '' -f /var/www/.ssh/id_ed25519   # la .pub va al authorized_keys del destino
sudo -u www-data ssh usuario@host true                                    # pregunta por la huella del destino: acéptala
```

La clave queda en el servidor web: en el `authorized_keys` del destino ponle `restrict` delante, y que ningún sitio publique `/var/www` entero. Después corre una vez a mano la orden del cron (con `sudo -u www-data`): si no imprime nada, salió bien.

```
# /etc/cron.d/copias-url-routing   (cron manda por correo lo que el script imprime: si todo salió bien, no imprime nada)
MAILTO=tu@correo.com
15 3 * * *  www-data  cd /var/www/php/url-routing && php bin/copias.php --destino=/var/backups/url-routing --enviar='rsync -a {archivo} usuario@host:/copias/url-routing/'
```

- Lee cada sitio de su `DB_DSN_GENEALOGY` y `DB_DSN_POS` (como la aplicación). `sqlite:` se copia con `VACUUM INTO` (una copia consistente, también con el WAL); `pgsql:` con `pg_dump -Fc`, así que `pg_dump` y `pg_restore` tienen que estar en el `PATH` de quien corre el cron y su rol (`DB_USER_GENEALOGY`, `DB_PASSWORD_GENEALOGY`) tiene que poder leer la base. La clave va por `PGPASSWORD`, no en la línea de comandos.
- Deja `genealogy-AAAA-MM-DD.dump` y `pos-AAAA-MM-DD.sqlite` (con `.age` al final si se cifran), con permiso `600` (la carpeta, `700` si la crea él). **Cada copia se comprueba antes de tomar su nombre** (`pg_restore --list` o `integrity_check`): una copia a medias nunca se confunde con una buena.
- **Borra** las de más de `--dias` días (30 por omisión) **solo después de que la copia nueva de ese sitio salió bien**: un respaldo que falla no deja sin copias buenas.
- `--enviar` corre tu comando una vez por copia nueva para sacarla del servidor (`{archivo}` es la ruta, ya entrecomillada). Si falla, sale con 1 y la copia local queda. `--sitios=genealogy` copia solo algunos; también existen `COPIAS_DESTINO`, `COPIAS_DIAS` y `COPIAS_ENVIAR`.
- Sale con 0 sin imprimir nada, con 1 si algo falló (dice qué en stderr; los demás sitios se copian igual) y con 2 si se usó mal. **Sin `--cifrar-para` no cifra.**
- **Cifrar (opcional).** Instala age (`apt install age`), genera un par **en otro equipo** (`age-keygen -o clave.txt`; imprime la clave pública `age1…`) y pasa **solo la pública**: `--cifrar-para=age1…` (varias separadas por comas, o `COPIAS_CIFRAR_PARA`). Así **el servidor no puede descifrar sus propias copias**: quien se lleve las copias, o entre al servidor, no las lee. A cambio, **sin la clave privada no hay restauración**: guárdala fuera del servidor y, mejor, en dos lugares. Para restaurar: `age -d -i clave.txt -o genealogy.dump genealogy-AAAA-MM-DD.dump.age` y después `pg_restore` como siempre. Si age falta o falla, **el script falla y no deja ninguna copia en claro de reemplazo**. La copia en claro se hace con un nombre que termina en `.parcial` (nunca se toma por una copia) y se borra apenas se cifra; si una corrida muere a medias, la siguiente borra lo que dejó.
- **Vigilar que sigan llegando** (`--vigilar`, otro cron). Un cron que dejó de correr no manda ningún correo, y se nota el día que hace falta una copia. `php bin/copias.php --destino=… --vigilar[=DIAS]` no copia nada: mira la carpeta y, si algún sitio **no tiene ninguna copia, la última pasa de `DIAS` días (2 por omisión) o está vacía**, lo dice por stderr y sale con 1; si todo está bien no imprime nada. Lo mejor es correrlo **en la máquina a la que se mandan las copias** (con `--destino` apuntando a esa carpeta): un servidor caído no avisa de que está caído. Ejemplo: `30 9 * * *  usuario  php /ruta/url-routing/bin/copias.php --destino=/copias/url-routing --vigilar`.
- **Verificar una copia de verdad** (`--verificar`). Que una copia «pasó la comprobación» al hacerse no prueba que se pueda restaurar. `php bin/copias.php --verificar=genealogy-AAAA-MM-DD.dump.age --identidad=clave.txt` la restaura y **cuenta las filas de cada tabla**: una copia de SQLite se abre y pasa `integrity_check`; un volcado de PostgreSQL se restaura en una base temporal (`copias_verificar_…`) que se borra al terminar, así que hacen falta `createdb`, `pg_restore`, `psql` y `dropdb` y un rol que pueda crear bases (la conexión, de `PGHOST`, `PGPORT`, `PGUSER` y `PGPASSWORD`). Una copia cifrada pide `--identidad` (la clave privada de age), que **no está en el servidor**: corre esto en el equipo donde la guardas. Lo descifrado vive en un archivo temporal con permiso 600 que se borra siempre. Imprime las tablas con sus filas para que las compares con las de la base viva; sale con 1 si no se pudo restaurar o no hay ninguna tabla. **Es la forma de hacer el ensayo de restauración que falta: córrelo de vez en cuando (la frecuencia la decides tú) y tras cambiar algo de las copias.**
- Se probó con `pg_dump`, `createdb`, `pg_restore`, SQLite y age reales (`tests/App/Support/Copias*Test.php` y `tests/App/Integration/CopiasCliTest.php`). La línea de `cron` de arriba se corrió con `cron` de verdad, y el envío con `rsync` por SSH a otro usuario. **No se probó con un servidor de correo real.**

**Después de restaurar una copia, corre `php bin/persona.php reaplicar`.** Una copia anterior a una supresión trae de vuelta a la persona que se borró. `reaplicar` lista a quienes volvieron (la tabla `supresiones_persona` guarda sus ids, no sus nombres) y, con `--confirmar`, los quita otra vez. Ver «Acceso y supresión de una persona» en [`ACCESO.md`](./ACCESO.md).

## Cómo se probó

Con el código de `master`, en un directorio aparte (`git archive` + `composer install --no-dev --optimize-autoloader`) y una base **vacía**, sin la demostración (salvo donde se dice):

1. Un `.env` con los valores del paso 3, con los permisos de la guía (`640`, `root:www-data`; otro usuario no lo lee): PostgreSQL 16 para genealogía y SQLite para el POS.
2. Las migraciones de ambos sitios, otra vez para ver `sin migraciones pendientes`, y sobre una base que solo tenía la 001. Primero como root y luego como `www-data`: de ahí sale el aviso del paso 4.
3. El `INSERT` del usuario 1 con los comandos del paso 4, `psql` y `sqlite3`.
4. **nginx 1.24** con el ejemplo del repositorio (solo cambiaron el puerto, la raíz, el socket y la carpeta de logs) y **PHP-FPM 8.3.6** corriendo como `www-data`, con solo las extensiones de la tabla del paso 0. Los `curl` del paso 6 con y sin clave, en genealogía y en el POS, con `Authorization: Basic` y `Bearer`, y una sesión con cookie.
5. HTTPS con un certificado autofirmado en el mismo bloque `server`: la cookie sale `secure`, llega `Strict-Transport-Security` y las redirecciones son relativas.
6. Con la demostración cargada, desde el navegador del propietario: marcar a una persona como viva (sin el token CSRF da 403, con él 303) y ver que un visitante pasa de ver su nombre a «Persona viva» y vuelve; «Persona privada» para quien solo está en una colección privada.
7. Fallos: la base de PostgreSQL parada (500 sin detalle en la respuesta; la clave de la base no aparece ni en la respuesta ni en el log; y el sitio se recupera al volver la base), `LOG_FILE` en una carpeta que no existe (el sitio sigue sirviendo) y `OWNER_TOKEN` de menos de 20 caracteres (`/0/` da 404 y el log avisa).
8. El limitador (100 peticiones y luego 429 con `Retry-After`), `/ready` (200 con la base al día; 503 con una migración nueva sin aplicar, y vuelve a 200 al migrar), y la recarga de PHP-FPM con la señal `USR2` (la que envía `systemctl reload`) y de nginx, con OPcache activo.
9. Los comandos de copia de seguridad del paso 11, y restaurar el volcado en una base nueva.

De ahí salieron, además de las dos correcciones de la prueba anterior (sin el usuario 1, `/0/` daba 404 con la clave correcta; y `composer install --optimize-autoloader` imprimía avisos de PSR-4 por `tests/`), tres cambios en esta guía: las migraciones y el `INSERT` de SQLite se corren como `www-data` (una base creada por root no se podía escribir), la carpeta de logs de nginx hay que crearla (sin ella `nginx -t` falla), y `/.env` da 403, no 404.

### Repetirla

```bash
cd url-routing && ./deploy/smoke-test.sh
```

Levanta nginx y PHP-FPM en puertos altos de `127.0.0.1` dentro de un directorio temporal (que borra al terminar), instala el código como en el paso 1 y recorre los pasos 2 a 6 con el ejemplo de nginx del repositorio. Después recorre el ciclo de un pedido de retiro de punta a punta: el formulario, la base, y `bin/pedidos-retiro.php` (que con `--solo-nuevos` avisa una sola vez de lo que llegó, que avisa, sale con 1 cuando vence y con `--ocultar` deja la página en 410). También comprueba las cabeceras de los sitemaps, que phpunit no puede ver: `ETag`, `Last-Modified`, `Cache-Control: no-cache` y el 304 a quien ya tiene la copia. Necesita `nginx`, `php-fpm` de la misma versión que `php`, `composer`, `curl` y `openssl`; con `SMOKE_PG_DSN` (y `SMOKE_PG_USER`, `SMOKE_PG_PASSWORD`) usa una base PostgreSQL vacía para genealogía. Las variables están explicadas en el encabezado del script. Lo corre el job `despliegue` de `.github/workflows/pruebas-url-routing.yml`. Se probó que **falla** cuando algo está mal: con un nginx que quita la cabecera `Authorization` fallan los seis chequeos de `/0/`, y sin las reglas del ejemplo que niegan los archivos ocultos falla `/.env`.

**Apache** se probó una vez (2.4.58 con `mod_php`, por HTTP): las cabeceras, la clave con `Basic` y `Bearer`, `.htaccess` sin poder bajarse y el limitador. De ahí salió que `/health` se podía guardar 30 días en el navegador y que el `.htaccess` debilitaba `X-Frame-Options`. **Un proxy inverso** (nginx delante de ese Apache, mandando `X-Forwarded-Proto: https`) sirvió para ver que la cookie salía sin `secure`; ya no.

**Otra ronda** probó Apache con PHP-FPM y HTTPS, un nginx que termina el HTTPS delante, y las líneas de `cron` de esta guía con `rsync` por SSH. De ahí salió la preparación de `www-data` del paso 11, y que con SQLite dos compras o dos formularios a la vez fallaban con `database is locked` (ya esperan su turno).

**Lo que sigue sin probarse:** un certificado de verdad (certbot), las unidades de systemd (la recarga se probó con la señal, no con `systemctl`), PHP 8.1 y 8.2, y un servidor de correo real.
