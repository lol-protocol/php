# 🌍 Listado de países · guía rápida

Tabla de países con dos juegos de índices (genealogía y etiquetador POS) y los nacidos en la historia de cada uno. Todo se genera con Python, sin instalar nada para lo básico.

## 👀 Lo que puedes abrir ya
- 🗺️ `vista.html`: doble clic. Mapa, filtros y tabla. No necesita servidor ni internet (solo las fuentes tipográficas).
- 📊 `priorizacion.csv` y `paises.csv`: están en UTF-8. En Excel, impórtalos desde «Datos» → «Desde texto/CSV» y elige UTF-8: con doble clic pueden salir mal los acentos. LibreOffice pregunta la codificación al abrir.
- 📝 `informes/`: las tablas y resúmenes en Markdown.
- 🧩 `exportes/paises.json` y `exportes/paises.sql`: para usar los datos desde otros programas.

## 🪟 Correrlo en Windows
1. 🐍 Instala Python 3.13 desde python.org y marca «Add Python to PATH».
2. 📂 Abre PowerShell dentro de la carpeta `Listado-paises`.
3. ✅ Comprueba que todo está al día: `py generar_tabla.py --comprobar`
4. 🧪 Corre las pruebas: `py -m unittest pruebas`
5. 🔄 Si cambiaste `paises.csv` o los CSV de `datos/estaticos/`: `py generar_tabla.py` y revisa qué cambió.

## 🌐 Rehacer todo desde las fuentes (necesita internet)
`py descargar_fuentes.py --destino C:\temp\fuentes --rehacer`
Baja las fuentes fijadas, comprueba su SHA-256 y vuelve a correr todos los scripts. Si los datos no cambiaron, el resultado queda idéntico.

## 🖥️ Prueba de la vista en el navegador (opcional)
`pip install playwright==1.55.0` y la variable `CHROMIUM` con la ruta de Chromium; luego `py pruebas_navegador.py`.

## 📌 Ojo
- 🚀 No hay servidor ni base de datos. Si quieres copiar la vista y los exportes a una carpeta del VPS: `despliegue/desplegar-vps.sh --destino RUTA` (solo simula; con `--aplicar` copia y antes respalda; nunca borra nada del destino).
- ✋ No edites a mano lo generado (`informes/`, `exportes/`, `vista.html`, el bloque «Resumen» del README): `--comprobar` falla si no coincide.
- 📖 El detalle está en `README.md`; el contexto técnico, en `00-CONTEXTO_IA.md`; lo que falta, en `02-PENDIENTES.md`.
