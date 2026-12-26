# 🔖 Marcalibros (catálogo y aplicación) · guía rápida

Marcadores de lectura horizontales (7:1): un catálogo listo para usar y una web para crear los tuyos con una foto.

## 🪟 Probar la web en tu PC (Windows)
1. 🐘 Instala PHP 8.1 o más y activa en `php.ini`: `gd`, `fileinfo`, `mbstring` y `exif`.
2. 📂 Deja `defamatory-content-review/` al lado de esta carpeta (en el repositorio ya está así): revisa el texto que escribe la gente.
3. 💻 En PowerShell, dentro de `app\`: `php -S localhost:8080 -t public public/index.php`
4. 🌐 Abre http://localhost:8080

## 🖥️ Al VPS (Ubuntu 24.04)
Desde tu PC, con WSL o Git Bash, en `vps-setup/`:
1. 🔑 Prepara `vps.env` como dice `vps-setup/docs/00-LEEME.md`.
2. 🚀 `./remote-run.sh 06_E-setup-marcalibros-app.sh <tu-dominio>` (con `--png` genera también las descargas en PNG).
3. 🔁 Para actualizar, el mismo comando: conserva los marcalibros creados.

## ⚠️ Cuidados
- 💾 **No hay copias de seguridad** de los marcalibros creados: si se pierde el disco, se pierden.
- 🔗 El enlace es la única llave: quien lo tenga puede ver y borrar ese marcalibro.

## 🎨 Rehacer el catálogo
Instala lo de `generator/requirements.txt` y corre `python generator/generar_marcalibros.py`.

## 📚 Más
`README.md`, `app/README.md`, `brand-tokens.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
