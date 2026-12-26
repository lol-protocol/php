# 🎨 Listado-colores · guía rápida

Nombres de colores en 30 idiomas, con su hex y su significado, para reconocer palabras de color en un texto.

## 📂 Dónde está cada cosa
- ✏️ `datos/`: lo que se edita a mano (CSV).
- 🏗️ `generado/` y `exportes/`: salen del generador. **No se editan.**
- 📖 `generado/colores-por-idioma.md`: el índice para leer los colores en cada idioma.

## 🪟 En tu PC (Windows)
1. 🐍 Instala Python 3.10 o más. No hace falta nada más.
2. 💻 Abre PowerShell en `Listado-colores\`.
3. ✏️ Cambia el CSV que quieras y apunta el cambio en `CHANGELOG.md`.
4. 🏗️ `python generar-tabla.py`: rehace todo lo generado.
5. ✅ `python generar-tabla.py --comprobar` y `python -m unittest pruebas`.

⚠️ No se ha probado en Windows: la CI corre en Linux y macOS. Si algo falla ahí, usa WSL.

## 🖥️ Al VPS
No se despliega: son datos. Otros proyectos leen lo que hay en `exportes/`.

## 📚 Más
`README.md` (columnas, fuentes y límites), `00-CONTEXTO_IA.md` y `02-PENDIENTES.md`.
