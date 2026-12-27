# 📚 chat-con-libros · guía rápida

Chat con un libro: responde **citando pasajes** (sin IA) o, con tu clave, redactado por Claude.

## 💻 En tu PC (Windows)
1. 🐘 Instala PHP 8.1 o más (y, si quieres el port, Java 16+).
   - 🔧 En la carpeta de PHP, copia `php.ini-development` como `php.ini`.
   - ✏️ Quita el `;` del principio de estas tres líneas: `extension_dir = "ext"`, `extension=mbstring` y `extension=zip`.
   - ✅ Comprueba con `php -m`: tienen que salir `mbstring` y `zip` (la segunda es para leer EPUB y Word).
2. 📂 Pon tus `.txt`, `.epub`, `.docx` o `.pdf` en `datos\dinamicos\mis-libros\` (esa carpeta no se sube a git).
   - 📄 Para los PDF hace falta además `pdftotext` (viene en Poppler); si no está en el `PATH`, pon su ruta en la variable `PDFTOTEXT`.
3. 💬 `php bin\chat.php datos\dinamicos\mis-libros\mi.txt`
4. 🌐 Web: `php -S 127.0.0.1:8080 -t web` y abre http://127.0.0.1:8080
5. 🤖 Modo con IA (opcional), en PowerShell y dentro de la carpeta:
   - 📦 Instala [Composer](https://getcomposer.org/download/).
   - 📥 `composer require anthropic-ai/sdk guzzlehttp/guzzle`
   - 🔑 `$env:ANTHROPIC_API_KEY="tu clave"` (dura mientras esa ventana siga abierta).
   - ✅ `php bin\probar-ia.php` y luego `php bin\chat.php --ia datos\dinamicos\mis-libros\mi.txt`

## 🖥️ Al VPS (Ubuntu)
> ⚠️ La web **solo atiende en `localhost`** (es a propósito). En el VPS se usa por SSH o con un túnel.

1. 🔑 Copia `.env.ejemplo` a `.env` y completa los datos `<<COMPLETAR_...>>`. En `VPS_RUTA`, una carpeta propia, como `~/chat-con-libros`.
2. 🧪 Prueba en seco (no cambia nada): `bash despliegue/desplegar-vps.sh` (en WSL: `sudo apt install rsync openssh-client`; Git Bash no suele traer `rsync`).
3. 🚀 Aplica: `bash despliegue/desplegar-vps.sh --aplicar` (respalda antes y nunca borra en el VPS).
4. 🐘 En el VPS (Ubuntu) instala lo que hace falta: `sudo apt install php-cli php-mbstring php-zip php-xml rsync`. Sin `php-mbstring` el código falla; `php-zip` y `php-xml` son para leer EPUB y Word (para PDF, añade `poppler-utils`), y `rsync` lo usa el respaldo del script en el servidor. PHP 8.1 o más (`vps-setup/02_B-install-php.sh` del repo también lo instala).
5. 🤖 Modo con IA (opcional). El despliegue no copia `vendor/`: instala el SDK en el VPS, dentro de la carpeta.
   - 📦 `sudo apt install composer unzip`
   - 📥 `composer require anthropic-ai/sdk guzzlehttp/guzzle` (basta una vez: el despliegue no toca `vendor/`).
   - 🔑 `export ANTHROPIC_API_KEY=...` en la terminal desde la que abras el chat o la web.
   - ✅ `php bin/probar-ia.php`
6. 🌉 Para la web desde tu PC: `ssh -L 8080:127.0.0.1:8080 usuario@vps`, y en el VPS `php -S 127.0.0.1:8080 -t web`.

## 🧪 Comprobar que todo anda
`php pruebas/ejecutar.php` · más detalles en `README.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
