# 📚 chat-con-libros · guía rápida

Chat con un libro: responde **citando pasajes** (sin IA) o, con tu clave, redactado por Claude.

## 💻 En tu PC (Windows)
1. 🐘 Instala PHP 8.1 o más (y, si quieres el port, Java 16+).
2. 📂 Pon tus `.txt` / `.epub` en `datos\dinamicos\mis-libros\` (esa carpeta no se sube a git).
3. 💬 `php bin\chat.php datos\dinamicos\mis-libros\mi.txt`
4. 🌐 Web: `php -S 127.0.0.1:8080 -t web` y abre http://127.0.0.1:8080

## 🖥️ Al VPS (Ubuntu)
> ⚠️ La web **solo atiende en `localhost`** (es a propósito). En el VPS se usa por SSH o con un túnel.

1. 🔑 Copia `.env.ejemplo` a `.env` y completa los datos `<<COMPLETAR_...>>`.
2. 🧪 Prueba en seco (no cambia nada): `bash despliegue/desplegar-vps.sh` (en Git Bash o WSL; necesita `rsync` y `ssh`).
3. 🚀 Aplica: `bash despliegue/desplegar-vps.sh --aplicar` (respalda antes y nunca borra en el VPS).
4. 🐘 En el VPS hace falta PHP 8.1+ (`vps-setup/02_B-install-php.sh` del repo lo instala).
5. 🌉 Para la web desde tu PC: `ssh -L 8080:127.0.0.1:8080 usuario@vps`, y en el VPS `php -S 127.0.0.1:8080 -t web`.

## 🧪 Comprobar que todo anda
`php pruebas/ejecutar.php` · más detalles en `README.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
