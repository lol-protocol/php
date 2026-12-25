# 🛡️ Revisión de contenido difamatorio — guía corta

Para ti, sin tecnicismos. El detalle completo está en [README.md](README.md).

## 🧭 Qué es

Una librería PHP que detecta insultos, amenazas y acusaciones en nombres y en mensajes de chat, en 33 idiomas.
**Propone** una decisión (`approve`, `review` o `reject`); los casos `review` los resuelve una persona.

## ✅ Probarla en tu equipo

1. 🧰 Necesitas PHP 8.1 o más (con `mbstring` y `ctype`) y Composer. `intl` es opcional.
2. 📦 `composer install`
3. 🧪 `./vendor/bin/phpunit`
4. 👀 Demo en el navegador: `php -S localhost:8000 public/router.php` y abre `http://localhost:8000/`.

En Windows, usa **WSL** (Ubuntu) o **Git Bash** para esos comandos.

## 🔌 Usarla

- 🌐 **Endpoint:** `POST /moderar.php` con `{"text": "…", "language": "spa"}`. En la demo de arriba la ruta es `/moderar` (con `.php` da 404).
- 🔤 El idioma va **siempre en tres letras** (`spa`, `por`, `yue`). Con dos (`es`) responde error.
- 🚦 Límite por IP: 30 peticiones por minuto (`MODERAR_POR_MINUTO`).
- 🗂️ En un servidor compartido define `MODERAR_LIMITES_DIR` con una carpeta tuya. Con PHP-FPM va en nginx, con `fastcgi_param`
  (ejemplo en el README, «Antes de publicarlo»): exportarla en la consola no sirve.
- 🙈 Publica **solo** la carpeta `public/`: `config/`, `src/` y `vendor/` no deben quedar visibles.

## 🖥️ De tu Windows al VPS

- 📖 Para preparar el servidor: [vps-setup/docs/00-LEEME.md](../vps-setup/docs/00-LEEME.md). Después, para publicar esta carpeta:
  1. 📦 En PowerShell, desde la carpeta que la contiene:
     `tar --exclude=vendor --exclude=.git -czf moderacion.tar.gz defamatory-content-review`
     `scp .\moderacion.tar.gz <COMPLETAR_USUARIO>@<COMPLETAR_IP_DEL_VPS>:/tmp/`
  2. 🔌 En el VPS: `mkdir -p /tmp/moderacion && tar -xzf /tmp/moderacion.tar.gz -C /tmp/moderacion --strip-components=1`
  3. 🔎 Simula: `cd /tmp/moderacion && bash despliegue/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS>`
  4. ✅ Aplica: `sudo bash despliegue/desplegar-vps.sh --destino=<COMPLETAR_RUTA_EN_EL_VPS> --aplicar`. Respalda lo que había y no
     borra nada; al terminar dice qué sigue. Lleva `sudo` porque el respaldo va a `/var/backups/`; sin él, elige una carpeta tuya
     con `--respaldos=RUTA`.
- 📤 `vps-setup/remote-run.sh` sube esta carpeta al VPS solo junto con los scripts de Marcalibros (`06_E-…`).
- ❓ **Faltante:** el script no configura nginx ni el dominio: publicar `public/moderar.php` se hace a mano.

## ⚠️ Cuidados

- 🧑‍⚖️ Nada de esto sustituye a una persona: lee [docs/RIESGOS.md](docs/RIESGOS.md).
- 🔐 Los diccionarios `moderate` y `basic` no tienen revisión de hablante nativo. No cambies términos étnicos, religiosos ni de discapacidad, ni severidades, sin esa revisión.
- 🧱 Pruebas completas antes de empujar: `phpunit`, PHPStan, `php bin/benchmark.php 2000` y `node --test 'js/tests/*.test.js'`.
