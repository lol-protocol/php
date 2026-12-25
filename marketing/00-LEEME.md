# 📣 marketing · guía rápida

Frases, logo, iconos e imágenes de **conce.com**, el árbol genealógico. El etiquetador POS tiene otra marca y no usa esto.

## ✍️ Usar una frase
1. 📖 Búscala en `frases.md` (o en `idiomas/`, en otros 15 idiomas).
2. 🔎 Si promete algo, mira en `VERIFICACION.md` si el producto lo respalda.
3. 👤 `[Nombre]` lo cambias tú por el de cada persona.

## 🪟 Sacar los textos con la marca puesta (Windows)
1. 🐘 Instala PHP (la CI usa 8.3).
2. 💻 En PowerShell, desde la raíz del repositorio:
   - `php marketing/render.php --check` revisa la configuración.
   - `php marketing/render.php` deja las copias en `marketing/dist/`.

🏷️ El nombre de la marca se cambia en un solo sitio: `config.json`.

## 🖥️ Al VPS
No se despliega: son textos e imágenes para copiar.

## ⚠️ Ojo
Las traducciones son un borrador: ningún hablante nativo las ha revisado.

## 📚 Más
`README.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
