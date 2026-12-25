# 🧭 Léeme: de Windows al VPS

Esta carpeta guarda **estadística y vocabulario** sobre cuánto se vivía y de qué se moría (nunca datos de personas). Aquí solo está cómo llevarla a tu servidor. El detalle del proyecto está en [`README.md`](README.md).

## 🧰 Qué necesitas

- 🪟 En Windows: Git, **WSL** con Ubuntu (o Git Bash) y acceso por SSH al VPS.
- 🐧 En el VPS (Ubuntu 24.04 o 26.04): `rsync` y, si vas a usar el PHP, `php-intl` y `php-mbstring` (PHP 8.1 o más).

## 🚀 Pasos

1. 📥 En WSL: `git clone https://github.com/lol-protocol/php` y entra a `php/mortalidad-historica/`.
2. 🔑 Comprueba que entras al VPS: `ssh usuario@mi-servidor`.
3. 📝 Copia `despliegue/.env.ejemplo` a `despliegue/.env` y completa `DESTINO_SSH` y `DESTINO_RUTA`.
4. 👀 Simula (no cambia nada): `despliegue/desplegar-vps.sh`.
5. ✅ Si la lista es la esperada: `despliegue/desplegar-vps.sh --aplicar`.
6. 🌐 Si quieres ver `vista.html` desde el navegador, sírvela con el servidor web del VPS. Cómo se configura nginx está en [`../vps-setup/`](../vps-setup/).

## 🛟 Si algo sale mal

- 🗄️ Antes de copiar se respalda el destino en `DESTINO_RUTA.respaldo-FECHA`: restaura copiando esa carpeta de vuelta.
- 🧹 El script **nunca borra** archivos del servidor.

## ⚠️ Antes de mostrar esto con personas

Lee [`PRIVACIDAD.md`](PRIVACIDAD.md): las causas de muerte son datos sensibles.
