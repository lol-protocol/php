# 🏷️ etiquetador-pos · guía rápida

Le das un texto y te dice qué es cada palabra: sustantivo, verbo, adjetivo… En español, inglés, francés, portugués y alemán.

## 🪟 En tu PC (Windows)
1. 🐍 Instala Python 3.10 o más. No hace falta nada más: los modelos ya vienen.
2. 💻 Abre PowerShell en `etiquetador-pos\`.
3. 💬 `python etiquetar.py "La casa azul."`
4. 🌍 En otro idioma: `python etiquetar.py --idioma eng "The sky turned pink."`
5. 🌐 Como servicio web: `python app.py` (queda en http://127.0.0.1:8000)

## 🖥️ Al VPS (Ubuntu 24.04)
Se monta con los scripts de `vps-setup/`. Los comandos exactos están en [`api.md`](api.md), sección «Servirla en el VPS»:
1. 🧱 `06_B` crea la aplicación y su dominio, y `04` le pone HTTPS.
2. ⚙️ Se escribe en su `.env` dónde está la API y qué idiomas ofrece.
3. 🚀 `10_C` baja el código y la arranca.

⚠️ La API **no pide clave**: si la abres a internet, crea la app con `RATE_LIMIT=2r/s` (2 peticiones por segundo por IP en Nginx; ver `api.md`).

## 🙋 Ojo
Acierta mucho, pero no siempre. No basta para publicar una cita sin que alguien la revise.

## 🧪 Comprobar que todo anda
`python -m unittest -v pruebas`

## 📚 Más
`README.md`, `api.md`, `idiomas.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
