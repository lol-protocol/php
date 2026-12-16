# 🔭 Signos zodiacales · LÉEME

Los 12 signos del zodiaco occidental y los 12 animales del horóscopo chino en **30 idiomas**, con una ilustración SVG de cada uno, y extras de cultura popular: los 72 ángeles y 72 demonios, tres sistemas de árboles y numerología. **Solo referencia cultural: la astrología no tiene respaldo científico.** 🌙

## 🧰 Qué necesitas
- 🐍 **Python 3** (probado con 3.11, 3.12 y 3.13). No instala nada: usa solo la biblioteca estándar.
- 🐘 **PHP 8.1 o más** *(solo si quieres el port a PHP)*, con la extensión **mbstring** (en Ubuntu, el paquete `php-mbstring`). La extensión `intl` es opcional.
- 🌐 **Playwright 1.55.0 y Chromium** *(solo para la prueba de la galería en el navegador)*.

## ▶️ Pasos (desde esta carpeta)
1. ✅ Comprobar que todo está al día: `python3 generar.py --comprobar`
2. 🧪 Correr las pruebas: `python3 -m unittest pruebas`
3. 📖 Correr los ejemplos del código: `python3 -m doctest zodiaco.py`
4. 🐘 Correr el port a PHP: `php php/pruebas/ejecutar.php`
5. 🖼️ Ver las ilustraciones: abre `galeria.html` en el navegador.

## ✏️ Si cambias algo
- Los textos y las fechas están en `datos/*.json`. **No edites** lo generado (`constelaciones/`, `por-idioma/`, `revision/`, `galeria.html`, `datos/vectores.json`).
- Después de cambiar un dato: `python3 generar.py` y sube también lo que cambie.
- Si cambias una consulta de `zodiaco.py`, sigue el cambio en `php/src/Zodiaco.php`.
- Apunta el cambio en `CHANGELOG.md` y sube `version` en `datos/signos.json` (tienen que coincidir).
- Al cambiar archivos, regenera el manifiesto desde la raíz del repo: `python3 .github/scripts/manifiesto.py signos-zodiacales`.

## 📚 Dónde seguir
- 📖 `README.md`: uso, esquemas y decisiones.
- 🤖 `00-CONTEXTO_IA.md`: el contexto técnico para pasárselo a otra IA.
- 📝 `02-PENDIENTES.md`: lo que queda por hacer.
- 🗂️ `manifiesto.tsv`: qué es cada archivo.

## 🚧 Faltante
- 🖥️ **Despliegue a un VPS desde Windows:** no hay en la conversación datos de ningún VPS (servidor, usuario, ruta ni servidor web), así que no escribí esos pasos.
