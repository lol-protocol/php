# 🧬 Parsing-fb-in-mas · guía corta (Windows → VPS)

Lee páginas de perfil **ya guardadas** y volcados de datos abiertos, para genealogía. No descarga nada.
Detalle completo: `README.md`.

## 🪟 En tu Windows
1. 🧰 Instala **Git para Windows** (trae Git Bash, con `bash`, `tar` y `ssh`) o usa WSL.
2. 📂 Ten el repositorio entero (las carpetas `Parsing-fb-in-mas/` y `defamatory-content-review/` lado a lado).
3. 📝 En `despliegue/`, copia `.env.ejemplo` como `.env` y completa usuario, host, puerto y la carpeta del VPS (**ruta absoluta**, p. ej. `/home/usuario/genealogia`; no uses `~`).
4. 👀 En Git Bash, desde `Parsing-fb-in-mas/`: `bash despliegue/desplegar-vps.sh` → **solo simula**: te dice qué copiaría.
5. 🚀 Si todo se ve bien: `bash despliegue/desplegar-vps.sh --aplicar`. Antes de copiar respalda lo que ya hay en el VPS
   (`respaldos/AAAAMMDD-HHMMSS.tar.gz`) y nunca borra nada.

## 🐧 En el VPS (Ubuntu 24.04), una sola vez
```
sudo apt install php8.3-cli php8.3-mbstring php8.3-xml
```
(`php8.3-bz2` solo si vas a leer volcados de Wikidata `.json.bz2`).

## ▶️ Usar
- 🔎 Una página: `php Parsing-fb-in-mas/bin/analizar.php --capturado=2026-11-04 pagina.html`
- ✅ Comprobar que todo anda: `php Parsing-fb-in-mas/pruebas/ejecutar.php`
- 🛟 Si falta una extensión de PHP, el programa lo dice y termina con código 2.

## ⚠️ Ojo
- 🪟 Si clonas en Windows y el script falla con `invalid option name`, vuelve a clonar (el repo fuerza fin de línea LF en `despliegue/*.sh`) o corre `git add --renormalize .`.
- 🔐 El `.env` tiene tus datos del VPS: **no se sube a git** (la carpeta `despliegue/` lo ignora).
- 🧑‍⚖️ Todo lo que sale necesita revisión de una persona. De una persona viva no se guardan fechas, lugares ni parientes.
