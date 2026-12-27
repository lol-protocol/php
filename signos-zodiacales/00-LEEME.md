# 🔭 Signos zodiacales · LÉEME

Los 12 signos del zodiaco occidental y los 12 animales del horóscopo chino en **30 idiomas**, con una ilustración SVG de cada uno, y extras de cultura popular: los 72 ángeles y 72 demonios, tres sistemas de árboles y numerología. **Solo referencia cultural: la astrología no tiene respaldo científico.** 🌙

## 🧰 Qué necesitas
- 🐍 **Python 3** (probado con 3.11, 3.12, 3.13 y 3.14). No instala nada: usa solo la biblioteca estándar.
- 🐘 **PHP 8.1 o más** *(solo si quieres el port a PHP)*, con la extensión **mbstring** (en Ubuntu, el paquete `php-mbstring`). La extensión `intl` es opcional.
- 🌐 **Playwright 1.55.0 y Chromium** *(solo para la prueba de la galería en el navegador)*.

## ▶️ Pasos (desde esta carpeta)
1. ✅ Comprobar que todo está al día: `python3 generar.py --comprobar`
2. 🧪 Correr las pruebas: `python3 -m unittest pruebas`
3. 📖 Correr los ejemplos del código: `python3 -m doctest zodiaco.py`
4. 🐘 Correr el port a PHP: `php php/pruebas/ejecutar.php`
5. 🖼️ Ver las ilustraciones: abre `galeria.html` en el navegador.

## ✏️ Si cambias algo
- Los textos y las fechas están en `datos/*.json`. **No edites** lo generado (`constelaciones/`, `constelaciones-sin-fondo/`, `por-idioma/`, `revision/`, `galeria.html`, `datos/vectores.json`).
- Después de cambiar un dato: `python3 generar.py` y sube también lo que cambie.
- Si cambias una consulta de `zodiaco_nucleo/` (la fachada es `zodiaco.py`), sigue el cambio en la clase de `php/src/Nucleo/` que le corresponde (y en `php/src/Zodiaco.php` si cambia la API).
- Apunta el cambio en `CHANGELOG.md` y sube `version` en `datos/signos.json` (tienen que coincidir).
- Al cambiar archivos, regenera el manifiesto desde la raíz del repo: `python3 .github/scripts/manifiesto.py signos-zodiacales`.

## 📚 Dónde seguir
- 📖 `README.md`: uso, esquemas y decisiones.
- 🤖 `00-CONTEXTO_IA.md`: el contexto técnico para pasárselo a otra IA.
- 📝 `02-PENDIENTES.md`: lo que queda por hacer.
- 🗂️ `manifiesto.tsv`: qué es cada archivo.

## 🖥️ Desplegar a un VPS (desde Windows)
1. 🪟 Abre **Git Bash** o **WSL** en la carpeta del proyecto (hacen falta `bash`, `ssh` y `tar`).
2. 📝 Copia `despliegue/.env.ejemplo` a `despliegue/.env` y completa servidor, usuario y ruta. Si usas llave SSH, pon su ruta en `VPS_LLAVE` (el script no pregunta contraseñas).
3. 🔎 Simula: `./despliegue/desplegar-vps.sh` → solo muestra qué haría y no toca el servidor.
4. 🚀 Si se ve bien: `./despliegue/desplegar-vps.sh --aplicar` → respalda la carpeta del servidor y copia. **Nunca borra** nada del servidor.
5. 👀 Revisa en el servidor. Los respaldos quedan como `<ruta>.respaldo-<fecha>`.

## 🚧 Supuestos y faltante del despliegue
- 📦 Copia **todo** el proyecto salvo `.git`, cachés de Python y de Ruff y los `.env` con sus copias (`.env.bak`…). No sé qué quieres publicar ni qué servidor web lo sirve: dime qué archivos van y lo ajusto.
- 🧪 Probé la simulación y el orden de las órdenes con un `ssh` de mentira; **no lo probé contra un servidor real**.
