# 🧾 Cobros, ingresos y funnel · LÉEME

Un panel en PHP + PostgreSQL para ver cobros, pagos, cartera y funnel. 🔓 **No tiene login a propósito**:
hasta que el servidor lo proteja (paso 10), no cargues datos reales.

## 🚀 De Windows al VPS, paso a paso

Hace falta Windows 10 u 11 (ya traen `ssh` y `scp` en PowerShell) y un VPS con **Ubuntu 24.04**. Con **26.04** estos pasos también
funcionan, cambiando `php8.3` por `php8.5` en el paso 4 y en el nginx del paso 10; lo que no corre ahí son los scripts de `vps-setup/`, que se niegan.
Lo que está entre `<COMPLETAR_...>` lo ponés vos. En el servidor entrás con un usuario que pueda usar `sudo`; `<COMPLETAR_USUARIO_DE_LA_APP>`
es otro: con el que corre PHP (`www-data` en el PHP-FPM que instala Ubuntu).

1. 🖥️ Abrí **PowerShell** en la carpeta que contiene `cobros-ingresos-funnels`.
2. 📦 Empaquetá el proyecto **sin** `vendor/`, `.env`, `.git` ni volcados de respaldo, y subilo:
	`tar --exclude=vendor --exclude=.env --exclude=.git --exclude=datos/dinamicos -czf cobros-nuevo.tar.gz cobros-ingresos-funnels`
	`scp .\cobros-nuevo.tar.gz <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>:/tmp/`
	(`tar` y `scp` ya vienen en Windows 10 y 11; el `tar` de Windows no se probó en esta revisión)
3. 🔌 Entrá al servidor y desempaquetá:
	`ssh <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>`
	`mkdir -p /tmp/cobros-nuevo && tar -xzf /tmp/cobros-nuevo.tar.gz -C /tmp/cobros-nuevo --strip-components=1`
4. 🧰 **Solo la primera vez:** instalá lo que hace falta (PHP 8.3 con sus extensiones, PostgreSQL, nginx, Composer y `rsync`):
	`sudo apt update`
	`sudo apt install php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring postgresql nginx apache2-utils composer rsync`
	(en Ubuntu 26.04 los `php8.3-*` no existen: son `php8.5-*`. `apache2-utils` trae `htpasswd`, para la clave del paso 10)
5. 🔎 **Simulá** (no escribe nada):
	`cd /tmp/cobros-nuevo && bash deploy/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS>`
	(con `bash` porque Windows no guarda el permiso de ejecución; si dice `\r: command not found`, corré antes
	`sed -i 's/\r$//' deploy/desplegar-vps.sh`)
6. ✅ **Aplicá** (respalda lo que había y copia, sin borrar nada). Con `sudo`, porque escribe en `/var/www` y en `/var/backups`:
	`sudo bash deploy/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS> --dueno=<COMPLETAR_USUARIO_DE_LA_APP> --aplicar`
	`--dueno` va **cada vez** que apliques: deja lo copiado a nombre del usuario de la app, que si no, no puede escribir ahí.
7. 🗄️ **Solo la primera vez:** creá el usuario y la base, con una clave larga que no sea la de desarrollo:
	`sudo -u postgres psql -c "CREATE ROLE cobros_app LOGIN PASSWORD '<COMPLETAR_DB_CLAVE>';"`
	`sudo -u postgres psql -c "CREATE DATABASE cobros_ingresos_funnels OWNER cobros_app;"`
8. 🔑 **Solo la primera vez:** en la carpeta del proyecto (`cd <COMPLETAR_RUTA_EN_EL_VPS>`), creá el `.env` a nombre del usuario de la app:
	`sudo install -o <COMPLETAR_USUARIO_DE_LA_APP> -m 600 .env.ejemplo .env`
	Editalo con `sudo nano .env`: `DB_NAME=cobros_ingresos_funnels`, `DB_USER=cobros_app` y en `DB_PASSWORD` la clave del paso 7;
	quitale el `# ` a `RESPALDOS_CARPETA` y poné `/var/backups/cobros`.
	Y creá la carpeta de los respaldos de la base, que ese usuario no puede crear solo:
	`sudo install -d -o <COMPLETAR_USUARIO_DE_LA_APP> -m 700 /var/backups/cobros`
9. 🧱 En esa carpeta, como el usuario de la app (anteponé `sudo -u <COMPLETAR_USUARIO_DE_LA_APP>` a cada comando):
	`composer install --no-dev --optimize-autoloader`. Después:
	- Si la base **ya tenía datos**: `php bin/respaldar.php --carpeta=/var/backups/cobros` y recién
		entonces `php bin/migrar.php`.
	- Si es **nueva**: `php bin/migrar.php` y después el respaldo (con la base vacía, `respaldar.php` termina con error).
	Al final, `php bin/actualizar_tasas.php`.
10. 🔐 Poné nginx con usuario y clave en **todo** el `server` (ejemplo en «Despliegue en producción» del `README.md`, con el
	socket del PHP-FPM de Ubuntu) y comprobá desde afuera:
	`php bin/comprobar_acceso.php https://<COMPLETAR_DOMINIO>` → tiene que decir `PROTEGIDO`.
11. ⏰ Instalá los crons (`deploy/cobros.cron`) con `sudo crontab -u <COMPLETAR_USUARIO_DE_LA_APP> -e` y mirá `sudo -u <COMPLETAR_USUARIO_DE_LA_APP> php bin/estado.php`:
	cinco filas en `OK`.

La clave de la base (`DB_PASSWORD`) **no va en git ni en el paquete que subís**: va en el pool de PHP-FPM o en un
`.env` del servidor, con permisos `600` (la app lo lee de `<proyecto>/.env`, de la carpeta de arriba o de la ruta de
`APP_ENV_FILE`; con `vps-setup/` lo deja el propio script). El script de despliegue nunca toca el `.env` del destino.

## ⚠️ Ojo

- 🗑️ La migración `021` **borra** las fechas de nacimiento (deja solo el rango de edad): en una base con
	clientes reales no se recuperan salvo de un respaldo. Las `022` a `024` solo agregan tablas y columnas.
- 💾 Un respaldo que nunca se restauró no se sabe si sirve: probalo una vez en una base de prueba.

## 📚 Dónde está el detalle

- 📖 `README.md`: todo el proyecto. 🧭 `docs/DESPLIEGUE.md`: el primer despliegue, con cómo comprobar cada paso.
- 🤖 `00-CONTEXTO_IA.md`: para pasárselo a otra IA. 📝 `01-CAMBIOS.md` y `02-PENDIENTES.md`: qué se cambió y qué falta.
- 🛠️ Si el servidor se arma con `vps-setup/`, mirá la sección «Si el servidor se arma con `vps-setup/`» de `docs/DESPLIEGUE.md`.
