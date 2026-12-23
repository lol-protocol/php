# 🧾 Cobros, ingresos y funnel · LÉEME

Un panel en PHP + PostgreSQL para ver cobros, pagos, cartera y funnel. 🔓 **No tiene login a propósito**:
hasta que el servidor lo proteja (paso 9), no cargues datos reales.

## 🚀 De Windows al VPS, paso a paso

Hace falta Windows 10 u 11 (ya traen `ssh` y `scp` en PowerShell) y un VPS con **Ubuntu 24.04** (los scripts de `vps-setup/` no corren en otra versión: se niegan en la 26.04).
Lo que está entre `<COMPLETAR_...>` lo ponés vos.

1. 🖥️ Abrí **PowerShell** en la carpeta que contiene `cobros-ingresos-funnels`.
2. 📦 Empaquetá el proyecto **sin** `vendor/`, `.env`, `.git` ni volcados de respaldo, y subilo:
	`tar --exclude=vendor --exclude=.env --exclude=.git --exclude=datos/dinamicos -czf cobros-nuevo.tar.gz cobros-ingresos-funnels`
	`scp .\cobros-nuevo.tar.gz <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>:/tmp/`
	(`tar` y `scp` ya vienen en Windows 10 y 11; el `tar` de Windows no se probó en esta revisión)
3. 🔌 Entrá al servidor y desempaquetá:
	`ssh <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>`
	`mkdir -p /tmp/cobros-nuevo && tar -xzf /tmp/cobros-nuevo.tar.gz -C /tmp/cobros-nuevo --strip-components=1`
4. 🔎 **Simulá** (no escribe nada):
	`cd /tmp/cobros-nuevo && bash deploy/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS>`
	(con `bash` porque Windows no guarda el permiso de ejecución; si dice `\r: command not found`, corré antes
	`sed -i 's/\r$//' deploy/desplegar-vps.sh`)
5. ✅ **Aplicá** (respalda lo que había y copia, sin borrar nada):
	`bash deploy/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS> --aplicar`
6. 🗄️ **Solo la primera vez:** creá el usuario y la base, con una clave larga que no sea la de desarrollo:
	`sudo -u postgres psql -c "CREATE ROLE cobros_app LOGIN PASSWORD '<COMPLETAR_DB_CLAVE>';"`
	`sudo -u postgres psql -c "CREATE DATABASE cobros_ingresos_funnels OWNER cobros_app;"`
7. 🔑 **Solo la primera vez:** en la carpeta del proyecto, `cp .env.ejemplo .env` y `chmod 600 .env`; en ese `.env`,
	poné `DB_NAME=cobros_ingresos_funnels`, `DB_USER=cobros_app` y en `DB_PASSWORD` la clave del paso 6. El dueño del
	archivo tiene que ser el usuario de la app.
8. 🧱 En esa carpeta, como el usuario de la app: `composer install --no-dev --optimize-autoloader`. Después:
	- Si la base **ya tenía datos**: `php bin/respaldar.php --carpeta=<COMPLETAR_CARPETA_DE_RESPALDOS>` y recién
		entonces `php bin/migrar.php`.
	- Si es **nueva**: `php bin/migrar.php` y después el respaldo (con la base vacía, `respaldar.php` termina con error).
	Al final, `php bin/actualizar_tasas.php`.
9. 🔐 Poné nginx con usuario y clave en **todo** el `server` y comprobá desde afuera:
	`php bin/comprobar_acceso.php https://<COMPLETAR_DOMINIO>` → tiene que decir `PROTEGIDO`.
10. ⏰ Instalá los crons (`deploy/cobros.cron`) y mirá `php bin/estado.php`: cinco filas en `OK`.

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
