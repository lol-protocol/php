# 👤 siluetas-ancestrales · guía corta (Windows → VPS)

Dibuja siluetas de personas de otras épocas y pueblos, en SVG. Detalle completo: `README.md`.

## 🪟 En tu Windows
1. 🖼️ **Solo mirar:** doble clic en `galeria.html` (elegir y descargar figuras) o en `prendas.html` (ver cada prenda). No hay que instalar nada.
2. ⌨️ **Línea de comandos:** instala Node 22 o más y, desde esta carpeta:
   `node bin/generar.js --semilla 7 --atuendo huaso -o huaso.svg`
3. 🏞️ **PNG:** la galería lo descarga con un botón. `bin/exportar.js` (PNG y PDF por comando) solo está probado en Linux.

## 🚀 Publicar la galería en el VPS
Son páginas estáticas: el VPS solo necesita un servidor web (Nginx, por ejemplo). **No necesita Node.**
1. 🧰 Instala **Git para Windows** (trae Git Bash, con `bash`, `tar` y `ssh`) o usa WSL.
2. 📝 En `despliegue/`, copia `.env.ejemplo` como `.env` y completa usuario, host, puerto y la carpeta del sitio.
3. 👀 En Git Bash, desde esta carpeta: `bash despliegue/desplegar-vps.sh` → **solo simula**.
4. ✅ Si se ve bien: `bash despliegue/desplegar-vps.sh --aplicar`. Antes respalda lo que reemplaza en `~/respaldos/` del VPS,
   y nunca borra nada.
5. 🌐 Abre `https://tu-dominio/galeria.html`.

## ⚠️ Ojo
- 🔐 El `.env` tiene los datos de tu VPS: **no se sube a git**.
- 🛠️ Si cambias algo de `src/` o `datos/`, corre `node bin/construir.js` antes de publicar: la galería usa `dist/`.
- 📚 Las figuras son ilustración aproximada, no una fuente histórica.
