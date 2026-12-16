# 🧾 Cobros, ingresos y funnel · LÉEME

Un panel en PHP + PostgreSQL para ver cobros, pagos, cartera y funnel. 🔓 **No tiene login a propósito**:
hasta que el servidor lo proteja (paso 7), no cargues datos reales.

## 🚀 De Windows al VPS, paso a paso

Hace falta Windows 10 u 11 (ya traen `ssh` y `scp` en PowerShell) y un VPS con Ubuntu.
Lo que está entre `<COMPLETAR_...>` lo ponés vos.

1. 🖥️ Abrí **PowerShell** en la carpeta que contiene `cobros-ingresos-funnels`.
2. 📦 Subí el proyecto a una carpeta de paso:
	`scp -r .\cobros-ingresos-funnels <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>:/tmp/cobros-nuevo`
3. 🔌 Entrá al servidor: `ssh <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>`
4. 🔎 **Simulá** (no escribe nada):
	`cd /tmp/cobros-nuevo && bash deploy/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS>`
	(con `bash` porque Windows no guarda el permiso de ejecución; si dice `\r: command not found`, corré antes
	`sed -i 's/\r$//' deploy/desplegar-vps.sh`)
5. ✅ **Aplicá** (respalda lo que había y copia, sin borrar nada):
	`bash deploy/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS> --aplicar`
6. 🧱 En esa carpeta, como el usuario de la app: `composer install --no-dev --optimize-autoloader`, después
	`php bin/respaldar.php --carpeta=<COMPLETAR_CARPETA_DE_RESPALDOS>`, `php bin/migrar.php` y `php bin/actualizar_tasas.php`.
7. 🔐 Poné nginx con usuario y clave en **todo** el `server` y comprobá desde afuera:
	`php bin/comprobar_acceso.php https://<COMPLETAR_DOMINIO>` → tiene que decir `PROTEGIDO`.
8. ⏰ Instalá los crons (`deploy/cobros.cron`) y mirá `php bin/estado.php`: cinco filas en `OK`.

La clave de la base (`DB_PASSWORD`) **no va en ningún archivo del proyecto**: va en el pool de PHP-FPM o,
con `vps-setup/`, en el `.env` del servidor. El script de despliegue nunca toca el `.env` de la carpeta del proyecto.

## ⚠️ Ojo

- 🗑️ Las migraciones `021` y `022` **borran** datos personales (fechas de nacimiento): en una base con
	clientes reales no se recuperan salvo de un respaldo.
- 💾 Un respaldo que nunca se restauró no se sabe si sirve: probalo una vez en una base de prueba.

## 📚 Dónde está el detalle

- 📖 `README.md`: todo el proyecto. 🧭 `docs/DESPLIEGUE.md`: el primer despliegue, con cómo comprobar cada paso.
- 🤖 `00-CONTEXTO_IA.md`: para pasárselo a otra IA. 📝 `01-CAMBIOS.md` y `02-PENDIENTES.md`: qué se cambió y qué falta.
- 🛠️ Si el servidor se arma con `vps-setup/`, mirá la sección «Si el servidor se arma con `vps-setup/`» de `docs/DESPLIEGUE.md`.
