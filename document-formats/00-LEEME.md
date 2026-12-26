# 📄 document-formats · guía rápida

Medidas de papeles, documentos, libros y pantallas por país, con una página de demostración en 30 idiomas.

## 🪟 En tu PC (Windows)
1. 🐍 Instala Python 3 (solo para abrir la demo) y 🟢 Node.js 22 (para las pruebas).
2. 💻 Abre PowerShell en `document-formats\`.
3. 🌐 `python -m http.server` y abre http://localhost:8000/app/

⚠️ La demo no funciona abriendo el archivo con doble clic: el navegador no deja leer los datos.

## ✏️ Si cambias algo
- 📊 Los datos están en `countries/`, `formats/`, `devices/` y `specs/`.
- 🧩 El código está en `src/`. Después corre `node tools/build_library.js`.
- ✅ Desde la raíz del repositorio: `node --test 'document-formats/tests/*.test.js'`

## 🖥️ Al VPS
❌ **FALTANTE:** no hay un despliegue descrito. La demo es estática: necesita `app/` y las cuatro carpetas de datos, una al lado de la otra. La API de `api_reference.json` es solo una especificación; no hay servidor.

## 📚 Más
`README.md` (en inglés, todo el detalle), `docs/Tutorials.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
