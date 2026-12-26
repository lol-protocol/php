# 🎛️ interruptores · guía rápida

Enciende y apaga funciones de las dos plataformas (genealogía y POS) desde un panel web interno.

## 🪟 En tu PC (Windows)
1. 🐘 Instala PHP 8.1 o más, con `mbstring` activada en `php.ini`.
2. 👤 Abre PowerShell en `interruptores\` y crea tu usuario: `php bin/usuarios.php crear <tu-nombre> editor` (te pide la clave).
3. 🌐 `php -S 127.0.0.1:8080 -t panel` y abre http://127.0.0.1:8080
4. 🎚️ Enciende, apaga o aplica una escena. «Deshacer» solo recuerda la última escena.

👀 Quien solo deba mirar entra con el rol `lector`.

## 🖥️ Al VPS
- 🐘 En el VPS (Ubuntu), una sola vez: `sudo apt install php-cli php-mbstring`.
- 🧾 Copia `despliegue/.env.ejemplo` como `despliegue/.env` y complétalo (ruta absoluta).
- 👀 Desde Git Bash o WSL: `bash despliegue/desplegar-vps.sh` solo simula.
- 🚀 `bash despliegue/desplegar-vps.sh --aplicar` respalda y copia; no borra nada ni toca `var/`.
- ❌ **FALTANTE:** cómo se llega al panel (red interna, VPN u otra autenticación) y el servidor web.
- 🔒 El panel **no se publica en internet**: va en una red interna, una VPN o detrás de otra autenticación.
- 📂 El servidor web debe apuntar solo a `panel/`, nunca a la carpeta entera.
- ⏰ Los cambios programados necesitan un cron, cada minuto: `php bin/programados.php ejecutar`.

## 🧪 Comprobar que todo anda
- `php pruebas/ejecutar.php` y `php pruebas/panel.php`
- `php bin/generar.php --comprobar`

## 📚 Más
`README.md` (todo el detalle), `FUNCIONES.md` (la lista de funciones), `CONTRATO.md` (para otra aplicación) y `02-PENDIENTES.md`.
