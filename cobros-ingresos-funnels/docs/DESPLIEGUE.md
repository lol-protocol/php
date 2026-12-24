# Primer despliegue de cobros-ingresos-funnels

Una lista de pasos, en orden, para poner el panel en un servidor por primera vez. Cada paso dice **cómo comprobar que quedó bien**
y **qué hacer si no**. El detalle de cada pieza está en el [README](../README.md); esto es solo el orden.

> **Antes de empezar, dos advertencias que no se pueden deshacer.**
>
> 1. **La migración `021` borra datos personales.** Elimina las columnas `fecha_nacimiento` de `clientes` y de
>    `usuarios_funnel` y deja solo el rango de edad. Con una base que ya tenga clientes reales, esas fechas **no se recuperan** de la
>    base; solo de los respaldos anteriores. En una base nueva no hay nada que perder.
> 2. **El panel no tiene login.** Hasta que el paso 5 diga `PROTEGIDO`, no cargues datos reales.

## Qué hace falta

- PHP 8.3 o más con `pdo_pgsql`, PHP-FPM, un servidor web (nginx, Caddy o Apache) y Composer.
- PostgreSQL, y el cliente (`pg_dump` y `pg_restore`, de una versión igual o mayor que la del servidor) en la misma máquina que corre los crons.
- Una dirección (`https://...`) y un certificado TLS.

## Si el servidor se arma con `vps-setup/`

El repositorio trae scripts para armar un VPS ([`vps-setup/`](../../vps-setup/README.md)). Con ellos, los pasos 2 y 3 de abajo **los hace el script**, y hay
dos diferencias que importan. **Esta ruta no la probé en un servidor real**: cada punto sale de leer los scripts.

1. **Orden:** `01-system-update.sh`, `02_B-install-php.sh`, `02_D-install-postgresql.sh`, `02_E-install-nginx.sh`, `02_F-install-certbot.sh`, y el vhost y el certificado
   (`03`, `04`). Después `06_A-setup-php-app.sh <app> <dominio> --docroot <carpeta>/public`, con la carpeta del proyecto dentro del repositorio
   (`vps-setup` acepta un docroot anidado). `06_A` crea el usuario de la app, su pool de PHP-FPM, la base `app_<app>` con clave aleatoria y la guarda como
   `DATABASE_URL` en `/var/www/<app>/.env` (modo 600).
2. **La base llega por `DATABASE_URL`, no por `DB_*`**: cobros la lee de ese `.env` (en la carpeta del proyecto o en la de arriba), así que **no hace falta**
   tocar el pool de PHP-FPM ni crear el rol a mano (paso 2) ni definir variables (paso 3). Sí hay que poner `APP_TIMEZONE`, que no la da el script:
   agregarla al mismo `.env` (`APP_TIMEZONE=America/Argentina/Buenos_Aires`).
3. **`10_C-deploy-app.sh` instala las dependencias en la carpeta del proyecto** (la que contiene el docroot, aunque sea una subcarpeta del repositorio), como el
   usuario de la app. Si Composer no está instalado, solo avisa: en ese caso, correr ahí `sudo -u <usuario> composer install --no-dev --optimize-autoloader`.
4. **Los comandos de `bin/` y los crons corren como el usuario de la app**, no como root ni `www-data`: el `.env` es modo 600 y solo ese usuario lo lee
   (`sudo -u <usuario> crontab -e`). Las migraciones (paso 4) también: `sudo -u <usuario> php bin/migrar.php`.
5. **Contraseña de nginx:** `07_A` ya trae una regla de fail2ban para las páginas con usuario y clave (`auth_basic`). Hay que agregar `auth_basic` y el
   `htpasswd` al vhost (paso 5), porque `06_A` no los pone.
6. **Cabeceras de seguridad:** `07_B` agrega las suyas en nginx y la app manda las propias (con una CSP más estricta). Comprobar con
   `curl -sI https://tu-dominio.com/` que no salgan duplicadas o contradictorias.

## Los pasos

### 1. El código y las dependencias

```bash
cd /ruta/al/proyecto
composer install --no-dev --optimize-autoloader
```

Comprobar: `php -v` dice 8.3 o más y `php -m | grep -E "pdo_pgsql|mbstring|ctype"` lista las tres. Si falta alguna, instalar el paquete de PHP que corresponda (en Ubuntu, `php-pgsql` y `php-mbstring`).

### 2. La base y su usuario

Con un superusuario de PostgreSQL, **con una clave que no sea la de desarrollo**:

```bash
psql -U postgres -c "CREATE ROLE cobros_app LOGIN PASSWORD '<una clave larga>';"
psql -U postgres -c "CREATE DATABASE cobros_ingresos_funnels OWNER cobros_app;"
```

Comprobar: `psql -h 127.0.0.1 -U cobros_app cobros_ingresos_funnels -c 'select 1'` pide la clave y contesta.

### 3. Las variables de entorno

`DB_NAME`, `DB_USER` y `DB_PASSWORD` son obligatorias (sin ellas la app no arranca y el log dice cuáles faltan). Lo más simple es un `.env` en la
carpeta del proyecto, a nombre del usuario de la app: lo leen el panel, los comandos de `bin/` y los crons.

```bash
sudo install -o <usuario> -m 600 .env.ejemplo .env    # y completar los <<COMPLETAR_...>>
```

La alternativa es definirlas en el entorno, que gana al `.env`: en el pool de PHP-FPM (`env[DB_PASSWORD] = ...`) para el panel, y exportadas en la
shell o en el cron para los comandos. **No** definir `APP_ENV`: en producción no existe. Poner también `APP_TIMEZONE` con la zona del negocio (por ejemplo `America/Argentina/Buenos_Aires`): define qué día es «hoy» para
vencimientos y rangos. Tabla completa: «Configuración» en el README.

Comprobar: más adelante, con `php bin/estado.php` (paso 7).

### 4. Aplicar las migraciones

```bash
php bin/migrar.php
```

Comprobar: dice qué aplicó (o «La base ya estaba al día») y `php bin/estado.php` muestra `OK  Migraciones  al día`.
Si falla a la mitad, no queda nada a medias (cada migración corre en una transacción): corregir la causa y volver a correrlo.

### 5. El servidor web, y comprobar que el panel pide credenciales

Configurar nginx como en «Despliegue en producción» del README, con autenticación básica o una lista de IPs **en todo el `server`**. Después,
**desde afuera y sin credenciales**:

```bash
php bin/comprobar_acceso.php https://tu-dominio.com
```

En el `php.ini` de PHP-FPM, poner `expose_php = Off`: así las respuestas no llevan la cabecera `X-Powered-By: PHP/8.x`, que le dice a cualquiera qué versión
corre. La app ya manda el resto de las cabeceras de seguridad (CSP estricta, `X-Frame-Options: DENY`, `nosniff`).

Comprobar: termina con `0` y dice `PROTEGIDO`. Con `1` y `ABIERTO` hay que corregir el servidor **antes de seguir**. Con `2` no pudo afirmar nada
(una redirección, un 404, un 500): probar con la dirección a la que redirige. Repetirlo después de cada cambio en la configuración del servidor web.

### 6. Las tasas de cambio reales

Hasta la primera corrida las tasas son de ejemplo y los totales en USD no valen.

```bash
php bin/actualizar_tasas.php --simular    # hace las cuentas y dice qué cambiaría, sin guardar nada
php bin/actualizar_tasas.php
```

Comprobar: `php bin/estado.php` muestra `OK  Tasas de cambio  al día`. Si la fuente no contesta (el servidor no sale a internet), se puede cargar un
archivo con `--archivo=tasas.json` (mismo formato que describe el README).

### 7. El primer respaldo, y probar que se restaura

La carpeta se crea antes, una sola vez: el usuario de la app no puede crear nada en `/var/backups`, y sin ella el respaldo de cada noche fallaría.

```bash
sudo install -d -o <usuario> -m 700 /var/backups/cobros
sudo -u <usuario> php bin/respaldar.php --carpeta=/var/backups/cobros
```

Comprobar: crea `base-AAAAMMDD-HHMMSS.dump`. **Restaurarlo una vez en una base de prueba** (receta en «Respaldos» del README): un respaldo que nunca
se restauró no se sabe si sirve. Y copiarlo a **otra máquina o disco**: un respaldo en el mismo servidor no protege del servidor. Para la copia a un disco externo, cifrado y a mano, ver [RESPALDOS-A-DISCO-EXTERNO.md](RESPALDOS-A-DISCO-EXTERNO.md).

### 8. Los crons

Las cuatro líneas están juntas en [`deploy/cobros.cron`](../deploy/cobros.cron), con una prueba que comprueba que cada comando existe, que no se pisan las
horas y que el respaldo y la alarma miran la misma carpeta. Copiarlo, **cambiar la ruta del proyecto, la carpeta de respaldos y el correo** (están
marcados arriba del archivo) e instalarlo con `crontab -e` (o en `/etc/cron.d/`, que además lleva el usuario antes del comando). Tienen que
correr como el usuario de la app (`sudo crontab -u <usuario> -e`), que es quien lee el `.env` y escribe en la carpeta de respaldos. Sin `.env`, las
variables `DB_*` tienen que estar en el entorno del cron.

Las tres primeras callan salvo que fallen; la cuarta es la alarma que avisa si alguna de las otras dejó de correr, y por eso no usa `>/dev/null`
(imprime solo si termina con `1`). Explicación de cada una en el README.

Comprobar: `php bin/estado.php` dice `OK` en las cinco filas, y al día siguiente el cron de `estado.php` no manda correo. Si manda, el correo dice qué fila pide atención.

### 9. La primera mirada

```bash
php bin/estado.php
```

Termina con `0` y sin filas `ATENCIÓN`. Después abrir el panel en el navegador y revisar el Dashboard.

## Después

- **Las decisiones sobre datos personales** (qué se guarda, la edad de mayoría de cada país, cuánto conservar los respaldos, quién ve el panel) están en
  [`DECISIONES-DE-DATOS-PERSONALES.md`](DECISIONES-DE-DATOS-PERSONALES.md). Hay siete países que quedaron en 18 con dudas: conviene decidirlos antes de
  atender clientes de ahí.
- **Depurar los respaldos anteriores a la `021`** (tienen las fechas de nacimiento) **y los hechos antes de anonimizar a alguien** (tienen su nombre,
  email y ciudad) si la idea es dejar de guardar esos datos: los respaldos viejos todavía los tienen. Con la retención de `--dias` (14 por defecto) se borran solos; las copias que hayas hecho
  a mano o en otra máquina, no.
